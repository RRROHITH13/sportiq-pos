<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * LogoService
 *
 * Handles receipt logo upload, processing and storage for SportIQ POS.
 *
 * Pipeline:
 *   1. Validate: png/jpg/jpeg, max 500 KB
 *   2. Resize: fit within 384 x 192 px
 *   3. Convert to 1-bit monochrome (threshold dither)
 *   4. Save preview PNG to storage/app/public/logo_preview.png
 *   5. Convert monochrome pixels -> ESC/POS GS v 0 raster bytes (pure PHP, no mike42 image class needed)
 *   6. Base64-encode -> store in settings (key: logo_escpos)
 */
class LogoService
{
    const MAX_W = 384;
    const MAX_H = 192;

    public function processUpload(UploadedFile $file): array
    {
        $allowedMimes = ['image/png', 'image/jpeg'];
        $mime = $file->getMimeType();
        if (!in_array($mime, $allowedMimes)) {
            return ['ok' => false, 'error' => 'Only PNG and JPG/JPEG files are allowed.'];
        }
        if ($file->getSize() > 500 * 1024) {
            return ['ok' => false, 'error' => 'File size must be 500 KB or less.'];
        }

        $src = $this->loadGd($file->getRealPath(), $mime);
        if (!$src) {
            return ['ok' => false, 'error' => 'Could not read image file.'];
        }

        $origW = imagesx($src);
        $origH = imagesy($src);

        [$newW, $newH] = $this->fitDimensions($origW, $origH, self::MAX_W, self::MAX_H);

        // Resize to truecolor first (white background for transparency)
        $resized = imagecreatetruecolor($newW, $newH);
        imagefill($resized, 0, 0, imagecolorallocate($resized, 255, 255, 255));
        imagecopyresampled($resized, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
        imagedestroy($src);

        // Convert to 1-bit monochrome using threshold
        $mono = imagecreate($newW, $newH);
        $white = imagecolorallocate($mono, 255, 255, 255);
        $black = imagecolorallocate($mono, 0, 0, 0);
        imagefill($mono, 0, 0, $white);

        for ($y = 0; $y < $newH; $y++) {
            for ($x = 0; $x < $newW; $x++) {
                $rgb = imagecolorat($resized, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >>  8) & 0xFF;
                $b =  $rgb        & 0xFF;
                $lum = (int)(0.299 * $r + 0.587 * $g + 0.114 * $b);
                if ($lum < 128) {
                    imagesetpixel($mono, $x, $y, $black);
                }
            }
        }
        imagedestroy($resized);

        // Save preview PNG
        $previewDir = storage_path('app/public');
        if (!is_dir($previewDir)) {
            mkdir($previewDir, 0755, true);
        }
        imagepng($mono, $previewDir . '/logo_preview.png');

        // Convert to ESC/POS bytes
        try {
            $escposData = $this->toEscposBytes($mono, $newW, $newH);
        } catch (\Exception $e) {
            imagedestroy($mono);
            Log::error('LogoService ESC/POS conversion: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'ESC/POS conversion failed.'];
        }

        imagedestroy($mono);

        Setting::set('logo_escpos',  base64_encode($escposData));
        Setting::set('logo_preview', 'logo_preview.png');
        Setting::set('logo_enabled', '1');
        Setting::set('logo_width',   (string)$newW);
        Setting::set('logo_height',  (string)$newH);

        Log::info(sprintf('LogoService: stored %dx%d px, %d ESC/POS bytes', $newW, $newH, strlen($escposData)));

        return ['ok' => true, 'width' => $newW, 'height' => $newH, 'bytes' => strlen($escposData)];
    }

    public function removeLogo(): void
    {
        Setting::set('logo_escpos',  '');
        Setting::set('logo_preview', '');
        Setting::set('logo_enabled', '0');

        $path = storage_path('app/public/logo_preview.png');
        if (file_exists($path)) {
            @unlink($path);
        }
    }

    /**
     * Returns raw ESC/POS GS v 0 bytes for the stored logo, or null if none.
     */
    public function getEscposBytes(): ?string
    {
        if (Setting::get('logo_enabled', '0') !== '1') {
            return null;
        }
        $b64 = Setting::get('logo_escpos', '');
        if (empty($b64)) {
            return null;
        }
        $bytes = base64_decode($b64, true);
        return ($bytes !== false && strlen($bytes) > 0) ? $bytes : null;
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function loadGd(string $path, string $mime): mixed
    {
        return match ($mime) {
            'image/png'  => @imagecreatefrompng($path),
            'image/jpeg' => @imagecreatefromjpeg($path),
            default      => false,
        };
    }

    private function fitDimensions(int $w, int $h, int $maxW, int $maxH): array
    {
        if ($w <= $maxW && $h <= $maxH) {
            // Still round to even
            return [max(2, (int)(floor($w / 2) * 2)), max(2, (int)(floor($h / 2) * 2))];
        }
        $ratio = min($maxW / $w, $maxH / $h);
        $newW  = (int)(floor($w * $ratio / 2) * 2);
        $newH  = (int)(floor($h * $ratio / 2) * 2);
        return [max(2, $newW), max(2, $newH)];
    }

    /**
     * ESC/POS GS v 0 raster image command.
     *
     * Format: 1D 76 30 <m> <xL> <xH> <yL> <yH> <data>
     *   m    = 0  (normal density)
     *   xL/H = bytes per row (little-endian) = ceil(width / 8)
     *   yL/H = number of rows (little-endian)
     *   data = packed bits, MSB first, 1 = black
     */
    private function toEscposBytes($mono, int $w, int $h): string
    {
        $bytesPerRow = (int)ceil($w / 8);
        $data = '';

        for ($y = 0; $y < $h; $y++) {
            for ($bx = 0; $bx < $bytesPerRow; $bx++) {
                $byte = 0;
                for ($bit = 0; $bit < 8; $bit++) {
                    $x = $bx * 8 + $bit;
                    $isBlack = false;
                    if ($x < $w) {
                        $idx = imagecolorat($mono, $x, $y);
                        $col = imagecolorsforindex($mono, $idx);
                        $lum = (int)(0.299 * $col['red'] + 0.587 * $col['green'] + 0.114 * $col['blue']);
                        $isBlack = ($lum < 128);
                    }
                    if ($isBlack) {
                        $byte |= (0x80 >> $bit);
                    }
                }
                $data .= chr($byte);
            }
        }

        $xL = $bytesPerRow & 0xFF;
        $xH = ($bytesPerRow >> 8) & 0xFF;
        $yL = $h & 0xFF;
        $yH = ($h >> 8) & 0xFF;

        return "\x1D\x76\x30\x00" . chr($xL) . chr($xH) . chr($yL) . chr($yH) . $data;
    }
}
