<?php
namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\PrinterService;
use App\Services\LogoService;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = [
            'printer_name'        => Setting::get('printer_name',        'Xprinter XP-365B'),
            'current_roll'        => Setting::get('current_roll',        'receipt'),
            'store_name'          => Setting::get('store_name',          'SportIQ'),
            'store_tagline'       => Setting::get('store_tagline',       'Your Sport, Our Passion'),
            'store_address'       => Setting::get('store_address',       'Colombo, Sri Lanka'),
            'store_phone'         => Setting::get('store_phone',         ''),
            'store_website'       => Setting::get('store_website',       ''),
            'store_instagram'     => Setting::get('store_instagram',     ''),
            'store_facebook'      => Setting::get('store_facebook',      ''),
            'store_whatsapp'      => Setting::get('store_whatsapp',      ''),
            'receipt_footer'      => Setting::get('receipt_footer',      'Thank you for shopping at SportIQ!'),
            'receipt_show_number' => Setting::get('receipt_show_number', '1'),
            'receipt_show_date'   => Setting::get('receipt_show_date',   '1'),
            'receipt_show_cashier'=> Setting::get('receipt_show_cashier','1'),
            'receipt_show_barcode'=> Setting::get('receipt_show_barcode','1'),
            'receipt_show_ig_qr'  => Setting::get('receipt_show_ig_qr',  '0'),
            // Logo
            'logo_enabled'        => Setting::get('logo_enabled',        '0'),
            'logo_preview'        => Setting::get('logo_preview',        ''),
            'logo_width'          => Setting::get('logo_width',          ''),
            'logo_height'         => Setting::get('logo_height',         ''),
        ];
        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'printer_name'        => 'required|string|max:255',
            'current_roll'        => 'required|in:label,receipt',
            'store_name'          => 'required|string|max:255',
            'store_tagline'       => 'nullable|string|max:255',
            'store_address'       => 'nullable|string|max:255',
            'store_phone'         => 'nullable|string|max:50',
            'store_website'       => 'nullable|string|max:255',
            'store_instagram'     => 'nullable|string|max:100',
            'store_facebook'      => 'nullable|string|max:100',
            'store_whatsapp'      => 'nullable|string|max:50',
            'receipt_footer'      => 'nullable|string|max:255',
            'receipt_show_number' => 'nullable|in:0,1',
            'receipt_show_date'   => 'nullable|in:0,1',
            'receipt_show_cashier'=> 'nullable|in:0,1',
            'receipt_show_barcode'=> 'nullable|in:0,1',
            'receipt_show_ig_qr'  => 'nullable|in:0,1',
        ]);

        $keys = [
            'printer_name','current_roll','store_name','store_tagline',
            'store_address','store_phone','store_website','store_instagram','store_facebook','store_whatsapp',
            'receipt_footer','receipt_show_number','receipt_show_date',
            'receipt_show_cashier','receipt_show_barcode','receipt_show_ig_qr',
        ];

        foreach ($keys as $key) {
            // Checkboxes not submitted = off = '0'
            $value = $request->has($key) ? $request->input($key) : '0';
            Setting::set($key, $value ?? '');
        }

        return redirect()->route('settings.index')->with('success', 'Settings saved!');
    }

    // ── Logo upload ───────────────────────────────────────────────────────────
    public function uploadLogo(Request $request)
    {
        $request->validate([
            'logo' => 'required|file|mimes:png,jpg,jpeg|max:512',
        ]);

        $svc    = new LogoService();
        $result = $svc->processUpload($request->file('logo'));

        if (!$result['ok']) {
            return redirect()->route('settings.index')
                ->with('error', 'Logo upload failed: ' . $result['error']);
        }

        return redirect()->route('settings.index')
            ->with('success', sprintf(
                'Logo saved! (%d × %d px, %s KB of ESC/POS data)',
                $result['width'],
                $result['height'],
                number_format($result['bytes'] / 1024, 1)
            ));
    }

    public function removeLogo(Request $request)
    {
        (new LogoService())->removeLogo();
        // fetch() sends POST with _method=DELETE — return JSON for JS, redirect for form
        if ($request->expectsJson() || $request->isXmlHttpRequest()) {
            return response()->json(['success' => true]);
        }
        return redirect()->route('settings.index')->with('success', 'Logo removed.');
    }

    public function toggleLogo(Request $request)
    {
        $enabled = $request->input('enabled', '0');
        Setting::set('logo_enabled', in_array($enabled, ['0', '1']) ? $enabled : '0');
        return response()->json(['success' => true, 'enabled' => Setting::get('logo_enabled')]);
    }

    // ── Roll switcher ─────────────────────────────────────────────────────────
    public function setRoll(Request $request)
    {
        $roll = $request->input('roll');
        if (!in_array($roll, ['label', 'receipt'])) {
            return response()->json(['success' => false, 'message' => 'Invalid roll type']);
        }
        Setting::set('current_roll', $roll);
        return response()->json(['success' => true, 'roll' => $roll]);
    }

    public function printerStatus()
    {
        $svc = new PrinterService();
        return response()->json($svc->testConnection());
    }

    public function testPrinter()
    {
        $roll = Setting::get('current_roll', 'receipt');
        if ($roll !== 'receipt') {
            return response()->json([
                'success' => false,
                'message' => 'Switch to Receipt Roll before testing ESC/POS print.',
            ]);
        }
        $svc    = new PrinterService();
        $result = $svc->testPrint();
        return response()->json([
            'success' => $result,
            'message' => $result
                ? 'Test page sent! Check your printer.'
                : 'Print failed. Check USB connection and printer name in Configuration.',
        ]);
    }

    public function testLabel()
    {
        return view('settings.test-label');
    }
}
