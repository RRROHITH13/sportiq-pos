<?php
namespace App\Services;

use Mike42\Escpos\PrintConnectors\FilePrintConnector;
use Mike42\Escpos\Printer;
use App\Models\Setting;
use App\Models\Sale;
use App\Models\Product;
use App\Services\LogoService;
use Illuminate\Support\Facades\Log;

/**
 * PrinterService — Xprinter XP-365B
 * Driver: Xprinter XP-365B  |  Port: USB001
 * ESC/POS bytes → temp .bin → PowerShell WritePrinter RAW
 */
class PrinterService
{
    const DEFAULT_NAME  = 'Xprinter XP-365B';
    const DIV_RECEIPT   = '------------------------------------------------'; // 48 chars
    const DIV_STAR      = '* * * * * * * * * * * * * * * * * * * * * * * *'; // 48 chars
    const DIV_LABEL     = '--------------------------------';                  // 32 chars

    protected string $printerName;
    protected string $psScript;

    public function __construct()
    {
        $this->printerName = Setting::get('printer_name', self::DEFAULT_NAME);
        $this->psScript    = storage_path('app/print/rawprint.ps1');
    }

    private function makeTempPrinter(string &$tmpFile): Printer
    {
        $tmpFile   = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'escpos_' . uniqid() . '.bin';
        $connector = new FilePrintConnector($tmpFile);
        return new Printer($connector);
    }

    private function sendToPrinter(string $tmpFile): bool
    {
        if (!file_exists($tmpFile) || filesize($tmpFile) === 0) {
            Log::error('ESC/POS temp file missing/empty: ' . $tmpFile);
            @unlink($tmpFile);
            return false;
        }

        $bytes = filesize($tmpFile);
        Log::info("ESC/POS ready: $tmpFile ($bytes bytes)");

        if (!file_exists($this->psScript)) {
            Log::error('rawprint.ps1 not found at: ' . $this->psScript);
            @unlink($tmpFile);
            return false;
        }

        $psFile  = str_replace('/', '\\', $this->psScript);
        $binFile = str_replace('/', '\\', $tmpFile);
        $name    = addslashes($this->printerName);

        $cmd = 'powershell -NonInteractive -NoProfile -ExecutionPolicy Bypass'
             . ' -File "' . $psFile . '"'
             . ' -file "'    . $binFile . '"'
             . ' -printer "' . $name    . '"'
             . ' 2>&1';

        Log::info('Running: ' . $cmd);
        $output  = shell_exec($cmd);
        $trimmed = trim((string)$output);
        Log::info('PS output: ' . $trimmed);

        @unlink($tmpFile);

        if (str_starts_with($trimmed, 'OK:')) {
            Log::info('Print SUCCESS: ' . $trimmed);
            return true;
        }

        Log::error('Print FAILED: ' . $trimmed);
        return false;
    }

    private function barcodeContent(string $value): string
    {
        return preg_match('/^\{[A-C]/', $value) ? $value : '{B' . $value;
    }

    // ── Connection test — reads real driver + status from Windows ─────────────
    public function testConnection(): array
    {
        if (!file_exists($this->psScript)) {
            return [
                'ok'      => false,
                'message' => 'rawprint.ps1 missing',
                'driver'  => 'Unknown',
                'status'  => 'Script missing',
            ];
        }

        // Pull Name, DriverName, PrinterStatus from WMI
        $wmicCmd = 'wmic printer where "name=\'' . addslashes($this->printerName) . '\'" '
                 . 'get Name,DriverName,PrinterStatus /format:csv 2>&1';
        $raw = (string)shell_exec($wmicCmd);
        Log::info('wmic printer csv: ' . $raw);

        // Parse CSV — wmic /format:csv gives: Node,DriverName,Name,PrinterStatus
        $driver   = 'Unknown';
        $wmicStatus = '';
        $found    = false;

        foreach (explode("\n", $raw) as $line) {
            $line = trim($line);
            if (empty($line)) continue;
            $cols = str_getcsv($line);
            // header row contains "DriverName"
            if (in_array('DriverName', $cols)) continue;
            if (count($cols) >= 4) {
                $found      = true;
                $driver     = trim($cols[1]);   // DriverName
                // PrinterStatus codes: 3=Idle/Ready, 4=Printing, 5=Warmup, 7=Error, others
                $wmicStatus = trim($cols[3]);   // PrinterStatus integer
            }
        }

        if (!$found) {
            return [
                'ok'      => false,
                'message' => 'Printer not found — check USB cable and power',
                'driver'  => 'Not found',
                'status'  => 'Offline',
            ];
        }

        // Map WMI PrinterStatus integer to friendly string
        $statusMap = [
            '1' => 'Other',    '2' => 'Unknown',  '3' => 'Idle',
            '4' => 'Printing', '5' => 'Warmup',   '6' => 'Stopped',
            '7' => 'Offline',
        ];
        $statusStr = $statusMap[$wmicStatus] ?? ('Code ' . $wmicStatus);

        // Also check for error/offline in raw text as fallback
        $rawLower = strtolower($raw);
        if (str_contains($rawLower, 'offline') || $wmicStatus === '7') {
            return [
                'ok'      => false,
                'message' => '"' . $this->printerName . '" is OFFLINE — check USB and power',
                'driver'  => $driver,
                'status'  => 'Offline',
            ];
        }

        $ok = in_array($wmicStatus, ['3', '4', '5', '']);

        return [
            'ok'      => $ok,
            'message' => $ok
                ? '"' . $this->printerName . '" ready ✓'
                : '"' . $this->printerName . '" — ' . $statusStr,
            'driver'  => $driver ?: 'Unknown',
            'status'  => $statusStr ?: 'Ready',
        ];
    }

    // ── Test print ────────────────────────────────────────────────────────────
    public function testPrint(): bool
    {
        try {
            $storeName = Setting::get('store_name', 'SportIQ');

            $tmpFile = '';
            $p = $this->makeTempPrinter($tmpFile);

            // ── Logo (if set) ────────────────────────────────────────────
            $this->printLogo($p);

            $p->setJustification(Printer::JUSTIFY_CENTER);
            $p->setEmphasis(true);
            $p->setTextSize(2, 2);
            $p->text(mb_substr($storeName, 0, 24) . "\n");
            $p->setTextSize(1, 1);
            $p->setEmphasis(false);
            $p->text("Xprinter XP-365B\n");
            $p->text(now()->format('d/m/Y  H:i:s') . "\n");
            $p->text(self::DIV_STAR . "\n");
            $p->setEmphasis(true);
            $p->text("TEST PRINT OK\n");
            $p->setEmphasis(false);
            $p->text(self::DIV_STAR . "\n");
            $p->feed(3);
            $p->cut();
            $p->close();
            return $this->sendToPrinter($tmpFile);
        } catch (\Exception $e) {
            Log::error('testPrint: ' . $e->getMessage());
            return false;
        }
    }

    // ── Print receipt — 80 mm roll (48 chars per line) ────────────────────────
    public function printReceipt(Sale $sale): bool
    {
        try {
            $sale->load('items.product', 'user');

            // ── Load all settings ────────────────────────────────────────
            $storeName    = Setting::get('store_name',           'SportIQ');
            $tagline      = Setting::get('store_tagline',        '');
            $storeAddress = Setting::get('store_address',        '');
            $storePhone   = Setting::get('store_phone',          '');
            $storeWebsite = Setting::get('store_website',        '');
            $instagram    = Setting::get('store_instagram',      '');
            $facebook     = Setting::get('store_facebook',       '');
            $whatsapp     = Setting::get('store_whatsapp',       '');
            $footer       = Setting::get('receipt_footer',       'Thank you for your purchase!');
            $showNumber   = Setting::get('receipt_show_number',  '1') === '1';
            $showDate     = Setting::get('receipt_show_date',    '1') === '1';
            $showCashier  = Setting::get('receipt_show_cashier', '1') === '1';
            $showBarcode  = Setting::get('receipt_show_barcode', '1') === '1';
            $showIgQr     = Setting::get('receipt_show_ig_qr',   '0') === '1';

            $isCash    = $sale->payment_method === 'cash';
            $receiptNo = str_pad($sale->id, 6, '0', STR_PAD_LEFT);
            $igHandle  = $instagram ? ltrim($instagram, '@') : '';
            $fbHandle  = $facebook  ? ltrim($facebook,  '@') : '';

            // 80mm @ 48cpl — all sprintf widths sum to ≤ 48
            $W = 48;

            $tmpFile = '';
            $p = $this->makeTempPrinter($tmpFile);

            // ════════════════════════════════════════════════════════════
            // HEADER
            // ════════════════════════════════════════════════════════════
            $p->setJustification(Printer::JUSTIFY_CENTER);

            // ── Logo (if set) ────────────────────────────────────────────
            $this->printLogo($p);

            $p->setEmphasis(true);
            $p->setTextSize(2, 2);                          // double-width+height → max 24 chars
            $p->text(mb_substr($storeName, 0, 24) . "\n");
            $p->setTextSize(1, 1);
            $p->setEmphasis(false);

            if ($tagline) $p->text(mb_substr($tagline, 0, $W) . "\n");

            $p->text(self::DIV_RECEIPT . "\n");

            // Contact block
            if ($storeAddress) $p->text(mb_substr($storeAddress,           0, $W) . "\n");
            if ($storePhone)   $p->text(mb_substr('Tel : ' . $storePhone,  0, $W) . "\n");
            if ($storeWebsite) $p->text(mb_substr('Web : ' . $storeWebsite,0, $W) . "\n");
            if ($igHandle)     $p->text(mb_substr('IG  : @' . $igHandle,   0, $W) . "\n");
            if ($fbHandle)     $p->text(mb_substr('FB  : ' . $fbHandle,    0, $W) . "\n");
            if ($whatsapp)     $p->text(mb_substr('WA  : ' . $whatsapp,    0, $W) . "\n");

            $p->text(self::DIV_RECEIPT . "\n");

            // ════════════════════════════════════════════════════════════
            // RECEIPT META
            // ════════════════════════════════════════════════════════════
            $p->setJustification(Printer::JUSTIFY_LEFT);

            // Payment type banner — bold, centred
            $p->setJustification(Printer::JUSTIFY_CENTER);
            $p->setEmphasis(true);
            $p->text(($isCash ? '** CASH RECEIPT **' : '** CARD RECEIPT **') . "\n");
            $p->setEmphasis(false);
            $p->setJustification(Printer::JUSTIFY_LEFT);

            if ($showNumber)  $p->text(sprintf("%-14s: %s\n", 'Receipt No', $receiptNo));
            if ($showDate)    $p->text(sprintf("%-14s: %s\n", 'Date',       $sale->created_at->format('d/m/Y  H:i')));
            // FIX: null-safe access — cashier name falls back if user was deleted
            if ($showCashier) $p->text(sprintf("%-14s: %s\n", 'Cashier',    mb_substr($sale->user?->name ?? 'N/A', 0, 31)));

            $p->text(self::DIV_RECEIPT . "\n");

            // ════════════════════════════════════════════════════════════
            // ITEMS
            // Qty(3) sp Name(22) sp Total(10) = 3+1+22+1+10 = 37 — with
            // price on second line indented, keeps names readable
            // ════════════════════════════════════════════════════════════
            $p->setEmphasis(true);
            $p->text(sprintf("%-3s  %-27s %11s\n", 'Qty', 'Description', 'Amount'));
            $p->setEmphasis(false);
            $p->text(self::DIV_RECEIPT . "\n");

            foreach ($sale->items as $item) {
                $name  = mb_substr($item->product->name, 0, 27);
                $sub   = number_format($item->subtotal, 2);
                // Line 1: qty + name + subtotal
                $p->text(sprintf("%-3s  %-27s %11s\n", $item->quantity, $name, $sub));
                // Line 2: unit price indented (47 chars max)
                $unitLine = '     @ LKR ' . number_format($item->price, 2) . ' each';
                $p->text(mb_substr($unitLine, 0, $W) . "\n");
            }

            // ════════════════════════════════════════════════════════════
            // TOTALS
            // ════════════════════════════════════════════════════════════
            $p->text(self::DIV_RECEIPT . "\n");

            // Subtotal line (normal size)
            $p->text(sprintf("%-38s %9s\n", 'Sub-total', number_format($sale->total + $sale->discount, 2)));

            if ($sale->discount > 0) {
                $p->text(sprintf("%-38s %9s\n", 'Discount', '-' . number_format($sale->discount, 2)));
            }

            // Double-width TOTAL — 24 printable cols: %-11s %12s = 23
            $p->setEmphasis(true);
            $p->setTextSize(2, 1);
            $p->text(sprintf("%-11s %12s\n", 'TOTAL', number_format($sale->total, 2)));
            $p->setTextSize(1, 1);
            $p->setEmphasis(false);

            $p->text(self::DIV_RECEIPT . "\n");

            // Payment detail
            if ($isCash) {
                $p->text(sprintf("%-38s %9s\n", 'Cash Tendered', number_format($sale->amount_tendered, 2)));
                $p->text(sprintf("%-38s %9s\n", 'Change',        number_format($sale->change, 2)));
            } else {
                $p->setEmphasis(true);
                $p->text(sprintf("%-38s %9s\n", 'Paid by Card', 'CARD'));
                $p->setEmphasis(false);
            }

            $p->text(self::DIV_RECEIPT . "\n");

            // ════════════════════════════════════════════════════════════
            // FOOTER
            // ════════════════════════════════════════════════════════════
            $p->setJustification(Printer::JUSTIFY_CENTER);

            if ($footer) {
                $p->setEmphasis(true);
                $p->text(mb_substr($footer, 0, $W) . "\n");
                $p->setEmphasis(false);
            }

            $p->text($sale->created_at->format('d/m/Y  H:i') . "\n");

            // ── Receipt barcode (height 40 = compact, not huge) ──────────
            if ($showBarcode) {
                $p->setBarcodeHeight(40);          // default is 162 — much smaller
                $p->setBarcodeTextPosition(Printer::BARCODE_TEXT_BELOW);
                $receiptBarcode = str_pad($sale->id, 10, '0', STR_PAD_LEFT);
                $p->barcode($this->barcodeContent($receiptBarcode), Printer::BARCODE_CODE128);
            }

            // ── Social QR codes ───────────────────────────────────────────
            if ($showIgQr && ($igHandle || $fbHandle)) {
                $p->text(self::DIV_RECEIPT . "\n");
                $p->text("Find us online\n");

                if ($igHandle) {
                    $p->text("Instagram: @" . mb_substr($igHandle, 0, 35) . "\n");
                    // size 4 = compact QR, fits nicely on 80mm
                    $p->qrCode('https://instagram.com/' . $igHandle,
                        Printer::QR_ECLEVEL_M, 4, Printer::QR_MODEL_2);
                }

                if ($fbHandle) {
                    $p->text("Facebook: " . mb_substr($fbHandle, 0, 37) . "\n");
                    $p->qrCode('https://facebook.com/' . $fbHandle,
                        Printer::QR_ECLEVEL_M, 4, Printer::QR_MODEL_2);
                }
            }

            $p->feed(4);
            $p->cut();
            $p->close();

            return $this->sendToPrinter($tmpFile);

        } catch (\Exception $e) {
            Log::error('printReceipt: ' . $e->getMessage());
            return false;
        }
    }


    // ── Print label — 50 mm × 25 mm roll ─────────────────────────────────────
    public function printLabel(Product $product, int $copies = 1): bool
    {
        try {
            $tmpFile = '';
            $p = $this->makeTempPrinter($tmpFile);

            for ($i = 0; $i < $copies; $i++) {
                $p->setJustification(Printer::JUSTIFY_CENTER);
                $p->setEmphasis(true);
                $p->text(mb_strtoupper(mb_substr($product->name, 0, 32)) . "\n");
                $p->setEmphasis(false);
                $p->barcode($this->barcodeContent($product->barcode), Printer::BARCODE_CODE128);
                $p->setTextSize(1, 1);
                $p->text($product->barcode . "\n");
                $p->text("LKR " . number_format($product->price, 2) . "\n");
                $p->feed(1);
            }

            $p->cut();
            $p->close();
            return $this->sendToPrinter($tmpFile);
        } catch (\Exception $e) {
            Log::error('printLabel: ' . $e->getMessage());
            return false;
        }
    }

    // ── Logo helper ───────────────────────────────────────────────────────────
    /**
     * Write pre-encoded ESC/POS logo bytes directly to the printer connector.
     * Caller must have already set JUSTIFY_CENTER before calling this.
     * Non-fatal — if anything goes wrong, receipt prints without logo.
     */
    private function printLogo(Printer $p): void
    {
        try {
            $bytes = (new LogoService())->getEscposBytes();
            if ($bytes === null) {
                return;
            }
            // Write raw ESC/POS bytes directly to the underlying connector.
            // FilePrintConnector implements write(string $data).
            $p->getPrintConnector()->write($bytes);
            $p->feed(1);
        } catch (\Exception $e) {
            Log::warning('printLogo skipped: ' . $e->getMessage());
        }
    }
}
