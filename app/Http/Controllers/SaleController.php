<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Setting;
use App\Services\PrinterService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SaleController extends Controller
{
    /* ── Sales PDF / Print Report ────────────────────────────────────────── */

    public function pdfReport(Request $request)
    {
        $dateFrom = $request->input('from', today()->toDateString());
        $dateTo   = $request->input('to',   today()->toDateString());

        // Clamp: from must be <= to
        if ($dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $sales = Sale::with('user', 'items')
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->latest()
            ->get();

        // Group by date (same logic as index)
        $grouped = [];
        foreach ($sales as $sale) {
            $date  = $sale->created_at->toDateString();
            $label = $this->dateLabel($sale->created_at);
            if (!isset($grouped[$date])) {
                $grouped[$date] = ['label' => $label, 'date' => $date, 'sales' => []];
            }
            $grouped[$date]['sales'][] = $sale;
        }
        $grouped = collect(array_values($grouped))->map(function ($group) {
            $group['sales'] = collect($group['sales']);
            return $group;
        });

        return view('sales.pdf-report', compact('grouped', 'dateFrom', 'dateTo'));
    }

    /* ── Sales History ──────────────────────────────────────────────────── */

    public function index(Request $request)
    {
        $query = Sale::with('user')->latest();

        // Search by receipt ID (strips # prefix)
        if ($search = $request->input('search')) {
            $id = ltrim(trim($search), '#');
            if (is_numeric($id)) {
                $query->where('id', (int) $id);
            }
        }

        $sales        = $query->paginate(50)->withQueryString();
        $currentRoll  = Setting::get('current_roll', 'receipt');

        // Group by calendar date
        $grouped = [];
        foreach ($sales as $sale) {
            $date  = $sale->created_at->toDateString();
            $label = $this->dateLabel($sale->created_at);
            if (!isset($grouped[$date])) {
                $grouped[$date] = ['label' => $label, 'date' => $date, 'sales' => []];
            }
            $grouped[$date]['sales'][] = $sale;
        }

        // Wrap each group's sales as a Collection (view uses ->count() and ->sum())
        // and wrap the outer array as a Collection too (view uses ->isEmpty())
        $grouped = collect(array_values($grouped))->map(function ($group) {
            $group['sales'] = collect($group['sales']);
            return $group;
        });

        return view('sales.index', compact('sales', 'grouped', 'currentRoll', 'search'));
    }

    /* ── Sale Detail ────────────────────────────────────────────────────── */

    public function show(Sale $sale)
    {
        $sale->load('items.product', 'user');
        $currentRoll = Setting::get('current_roll', 'receipt');
        return view('sales.show', compact('sale', 'currentRoll'));
    }

    /* ── Print Receipt (AJAX — called by POS modal & Sales pages) ────────
       POST /sales/{sale}/print-receipt-raw
       Returns JSON { success, message }
    ──────────────────────────────────────────────────────────────────────── */

    public function printReceiptRaw(Sale $sale)
    {
        $currentRoll = Setting::get('current_roll', 'receipt');

        if ($currentRoll !== 'receipt') {
            return response()->json([
                'success' => false,
                'message' => 'Label Roll is loaded — switch to Receipt Roll in Settings first.',
            ]);
        }

        try {
            $printer = new PrinterService();
            $ok      = $printer->printReceipt($sale);

            return response()->json([
                'success' => $ok,
                'message' => $ok
                    ? 'Receipt printed!'
                    : 'Print failed — check USB cable and printer power.',
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('printReceiptRaw: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Printer error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /* ── Reprint (form POST — for sales show page button) ───────────────── */

    public function reprint(Sale $sale)
    {
        $currentRoll = Setting::get('current_roll', 'receipt');

        if ($currentRoll !== 'receipt') {
            return back()->with('error', 'Label Roll is loaded — switch to Receipt Roll in Settings first.');
        }

        try {
            $printer = new PrinterService();
            $ok      = $printer->printReceipt($sale);
            return back()->with(
                $ok ? 'success' : 'error',
                $ok ? 'Receipt reprinted!' : 'Print failed — check USB cable and printer power.'
            );
        } catch (\Exception $e) {
            return back()->with('error', 'Printer error: ' . $e->getMessage());
        }
    }

    /* ── Date label helper ──────────────────────────────────────────────── */

    private function dateLabel(Carbon $date): string
    {
        if ($date->isToday())     return 'Today';
        if ($date->isYesterday()) return 'Yesterday';
        return $date->format('l, d M Y');
    }
}
