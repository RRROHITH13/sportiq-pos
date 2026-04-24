<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Report — SportIQ POS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 13px;
            color: #1a1a2e;
            background: #fff;
            padding: 32px 40px;
        }

        /* ── Date picker bar (screen only) ── */
        .filter-bar {
            position: fixed;
            top: 0; left: 0; right: 0;
            background: #1e3a5f;
            color: #fff;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            z-index: 200;
            flex-wrap: wrap;
        }
        .filter-bar label { font-size: 12px; font-weight: 600; color: #93c5fd; white-space: nowrap; }
        .filter-bar input[type="date"] {
            border: 1px solid #3b82f6;
            background: #162d4a;
            color: #fff;
            border-radius: 6px;
            padding: 6px 10px;
            font-size: 12px;
            outline: none;
        }
        .filter-bar input[type="date"]:focus { border-color: #60a5fa; }

        .btn-filter {
            padding: 7px 18px;
            background: #3b82f6;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-filter:hover { background: #2563eb; }

        .btn-print {
            padding: 7px 18px;
            background: #10b981;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            margin-left: auto;
        }
        .btn-print:hover { background: #059669; }

        .btn-back {
            padding: 7px 16px;
            background: transparent;
            color: #93c5fd;
            border: 1px solid #3b5a8a;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-back:hover { background: #162d4a; }

        /* Push content below fixed bar on screen */
        .page-body { padding-top: 56px; }

        /* ── Report header ── */
        .report-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            border-bottom: 3px solid #1e3a5f;
            padding-bottom: 18px;
            margin-bottom: 24px;
        }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand-logo {
            width: 48px; height: 48px;
            background: #1e3a5f;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 22px; font-weight: 900;
        }
        .brand-name { font-size: 22px; font-weight: 800; color: #1e3a5f; }
        .brand-sub  { font-size: 11px; color: #64748b; margin-top: 2px; }

        .report-meta { text-align: right; }
        .report-title { font-size: 18px; font-weight: 700; color: #1e3a5f; }
        .report-period { font-size: 13px; font-weight: 600; color: #3b82f6; margin-top: 4px; }
        .report-date  { font-size: 11px; color: #64748b; margin-top: 4px; }

        /* ── Summary cards ── */
        .summary-row { display: flex; gap: 16px; margin-bottom: 24px; }
        .summary-card {
            flex: 1;
            background: #f8faff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 18px;
        }
        .summary-card .label { font-size: 11px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; }
        .summary-card .value { font-size: 22px; font-weight: 800; color: #1e3a5f; margin-top: 4px; }
        .summary-card .sub   { font-size: 11px; color: #94a3b8; margin-top: 2px; }

        /* ── Day sections ── */
        .day-section { margin-bottom: 28px; page-break-inside: avoid; }
        .day-header {
            background: #f1f5f9;
            border-left: 4px solid #1e3a5f;
            padding: 8px 14px;
            margin-bottom: 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 0 6px 0 0;
        }
        .day-header .day-label { font-weight: 700; color: #1e3a5f; font-size: 13px; }
        .day-header .day-summary { font-size: 11px; color: #64748b; }

        /* ── Table ── */
        table { width: 100%; border-collapse: collapse; }
        thead tr { background: #1e3a5f; color: #fff; }
        thead th {
            padding: 9px 12px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            white-space: nowrap;
        }
        thead th.right  { text-align: right; }
        thead th.center { text-align: center; }

        tbody tr { border-bottom: 1px solid #e2e8f0; }
        tbody tr:nth-child(even) { background: #f8faff; }
        tbody tr:last-child { border-bottom: 2px solid #e2e8f0; }

        td { padding: 8px 12px; vertical-align: middle; }
        td.right  { text-align: right; font-variant-numeric: tabular-nums; }
        td.center { text-align: center; }
        td.mono   { font-family: 'Courier New', monospace; font-size: 12px; color: #475569; font-weight: 700; }

        .badge {
            display: inline-block;
            border-radius: 99px;
            padding: 2px 8px;
            font-size: 10px;
            font-weight: 700;
        }
        .badge-cash { background: #dcfce7; color: #15803d; }
        .badge-card { background: #dbeafe; color: #1d4ed8; }

        .total-amount { font-weight: 700; color: #1e3a5f; }

        /* Day total row */
        .day-total-row td {
            background: #f1f5f9 !important;
            font-weight: 700;
            font-size: 12px;
            color: #1e3a5f;
            border-top: 2px solid #cbd5e1;
        }

        /* ── Grand total ── */
        .grand-total-box {
            background: #1e3a5f;
            color: #fff;
            border-radius: 10px;
            padding: 18px 24px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .grand-total-box .gt-label { font-size: 14px; font-weight: 600; color: #93c5fd; }
        .grand-total-box .gt-value { font-size: 28px; font-weight: 900; }
        .grand-total-box .gt-sub   { font-size: 11px; color: #93c5fd; margin-top: 2px; }

        /* ── Footer ── */
        .report-footer {
            border-top: 1px solid #e2e8f0;
            padding-top: 14px;
            display: flex;
            justify-content: space-between;
            color: #94a3b8;
            font-size: 10px;
        }

        /* ── No results ── */
        .no-results {
            text-align: center;
            padding: 60px;
            color: #94a3b8;
            font-size: 14px;
            border: 2px dashed #e2e8f0;
            border-radius: 10px;
            margin-bottom: 24px;
        }

        @media print {
            body { padding: 20px 24px; }
            .filter-bar { display: none !important; }
            .page-body { padding-top: 0; }
            thead tr { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .grand-total-box { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .day-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            tbody tr:nth-child(even) { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .summary-card { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .day-section { page-break-inside: avoid; }
        }
    </style>
</head>
<body>

    {{-- Screen-only filter bar --}}
    <div class="filter-bar" id="filter-bar">
        <span style="font-weight:700;font-size:14px;">📊 Sales Report</span>

        <label>From:</label>
        <input type="date" id="date-from" value="{{ $dateFrom }}" max="{{ $dateTo }}">

        <label>To:</label>
        <input type="date" id="date-to" value="{{ $dateTo }}" min="{{ $dateFrom }}">

        <button class="btn-filter" onclick="applyFilter()">Apply Filter</button>

        <a href="{{ route('sales.index') }}" class="btn-back">← Back to Sales</a>

        <button class="btn-print" onclick="window.print()">🖨 Save as PDF / Print</button>
    </div>

    <div class="page-body">

        {{-- Report Header --}}
        <div class="report-header">
            <div class="brand">
                <div class="brand-logo">S</div>
                <div>
                    <div class="brand-name">SportIQ POS</div>
                    <div class="brand-sub">Point of Sale System</div>
                </div>
            </div>
            <div class="report-meta">
                <div class="report-title">📊 Sales Report</div>
                <div class="report-period" id="period-label">
                    @if($dateFrom === $dateTo)
                        {{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }}
                    @else
                        {{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }} — {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }}
                    @endif
                </div>
                <div class="report-date">Generated: {{ now()->format('d M Y, H:i') }}</div>
            </div>
        </div>

        {{-- Summary cards --}}
        @php
            $allSales   = $grouped->flatMap(fn($g) => $g['sales']);
            $grandTotal = $allSales->sum('total');
            $totalCount = $allSales->count();
            $cashCount  = $allSales->where('payment_method', 'cash')->count();
            $cardCount  = $allSales->where('payment_method', '!=', 'cash')->count();
        @endphp

        <div class="summary-row">
            <div class="summary-card">
                <div class="label">Total Sales</div>
                <div class="value">{{ $totalCount }}</div>
                <div class="sub">Transactions in period</div>
            </div>
            <div class="summary-card">
                <div class="label">Cash Sales</div>
                <div class="value">{{ $cashCount }}</div>
                <div class="sub">💵 Cash transactions</div>
            </div>
            <div class="summary-card">
                <div class="label">Card Sales</div>
                <div class="value">{{ $cardCount }}</div>
                <div class="sub">💳 Card transactions</div>
            </div>
            <div class="summary-card">
                <div class="label">Total Revenue</div>
                <div class="value" style="font-size:17px;">LKR {{ number_format($grandTotal, 2) }}</div>
                <div class="sub">Gross sales amount</div>
            </div>
        </div>

        {{-- Sales grouped by date --}}
        @if($grouped->isEmpty())
        <div class="no-results">
            😔 No sales found for the selected date range.<br>
            <span style="font-size:12px;margin-top:8px;display:block;">Try adjusting the dates using the filter bar above.</span>
        </div>
        @else

        @foreach($grouped as $group)
        <div class="day-section">
            <div class="day-header">
                <span class="day-label">📅 {{ $group['label'] }}</span>
                <span class="day-summary">
                    {{ $group['sales']->count() }} sale{{ $group['sales']->count() !== 1 ? 's' : '' }}
                    &nbsp;·&nbsp;
                    LKR {{ number_format($group['sales']->sum('total'), 2) }} total
                </span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Receipt #</th>
                        <th>Time</th>
                        <th>Cashier</th>
                        <th class="center">Items</th>
                        <th class="center">Payment</th>
                        <th class="right">Discount</th>
                        <th class="right">Total (LKR)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($group['sales'] as $sale)
                    <tr>
                        <td class="mono">#{{ str_pad($sale->id, 6, '0', STR_PAD_LEFT) }}</td>
                        <td style="color:#64748b;">{{ $sale->created_at->format('H:i') }}</td>
                        <td>{{ $sale->user->name }}</td>
                        <td class="center" style="color:#64748b;">
                            {{ $sale->items_count ?? $sale->items->count() }}
                        </td>
                        <td class="center">
                            @if($sale->payment_method === 'cash')
                                <span class="badge badge-cash">💵 Cash</span>
                            @else
                                <span class="badge badge-card">💳 Card</span>
                            @endif
                        </td>
                        <td class="right" style="color:#d97706; font-size:11px;">
                            {{ $sale->discount > 0 ? '-' . number_format($sale->discount, 2) : '' }}
                        </td>
                        <td class="right total-amount">{{ number_format($sale->total, 2) }}</td>
                    </tr>
                    @endforeach
                    {{-- Day subtotal --}}
                    <tr class="day-total-row">
                        <td colspan="6" style="text-align:right;padding-right:12px;">Day Subtotal:</td>
                        <td class="right">LKR {{ number_format($group['sales']->sum('total'), 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        @endforeach

        {{-- Grand total box --}}
        <div class="grand-total-box">
            <div>
                <div class="gt-label">Grand Total Revenue</div>
                <div class="gt-sub">{{ $totalCount }} transactions · {{ $grouped->count() }} day(s)</div>
            </div>
            <div>
                <div class="gt-value">LKR {{ number_format($grandTotal, 2) }}</div>
            </div>
        </div>

        @endif

        {{-- Footer --}}
        <div class="report-footer">
            <span>SportIQ POS — Confidential</span>
            <span>Period: {{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }} to {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }}</span>
            <span>Printed: {{ now()->format('d M Y H:i:s') }}</span>
        </div>

    </div>{{-- .page-body --}}

    <script>
    function applyFilter() {
        const from = document.getElementById('date-from').value;
        const to   = document.getElementById('date-to').value;
        if (!from || !to) { alert('Please select both dates.'); return; }
        if (from > to) { alert('From date cannot be after To date.'); return; }
        window.location.href = '{{ route("sales.pdf-report") }}?from=' + from + '&to=' + to;
    }

    // Allow Enter key to apply filter
    document.addEventListener('keydown', e => {
        if (e.key === 'Enter') applyFilter();
    });
    </script>

</body>
</html>
