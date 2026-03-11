<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products Report — SportIQ POS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 13px;
            color: #1a1a2e;
            background: #fff;
            padding: 32px 40px;
        }

        /* ── Header ── */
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
        .report-date  { font-size: 11px; color: #64748b; margin-top: 4px; }

        /* ── Summary cards ── */
        .summary-row {
            display: flex; gap: 16px; margin-bottom: 24px;
        }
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

        /* ── Table ── */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        thead tr {
            background: #1e3a5f;
            color: #fff;
        }
        thead th {
            padding: 10px 12px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            white-space: nowrap;
        }
        thead th.right { text-align: right; }
        thead th.center { text-align: center; }

        tbody tr { border-bottom: 1px solid #e2e8f0; }
        tbody tr:nth-child(even) { background: #f8faff; }
        tbody tr:last-child { border-bottom: none; }

        td {
            padding: 9px 12px;
            vertical-align: middle;
        }
        td.right  { text-align: right; font-variant-numeric: tabular-nums; }
        td.center { text-align: center; }
        td.mono   { font-family: 'Courier New', monospace; font-size: 11px; color: #64748b; }

        .product-name { font-weight: 600; color: #1a1a2e; }
        .category-badge {
            display: inline-block;
            background: #eff6ff;
            color: #2563eb;
            border-radius: 99px;
            padding: 2px 8px;
            font-size: 10px;
            font-weight: 600;
        }

        .stock-ok   { color: #16a34a; font-weight: 700; }
        .stock-low  { color: #d97706; font-weight: 700; }
        .stock-zero { color: #dc2626; font-weight: 700; }

        .price-cell { font-weight: 600; color: #1e3a5f; }

        /* ── Footer ── */
        .report-footer {
            border-top: 1px solid #e2e8f0;
            padding-top: 14px;
            display: flex;
            justify-content: space-between;
            color: #94a3b8;
            font-size: 10px;
        }

        /* ── Print actions (screen only) ── */
        .print-actions {
            position: fixed;
            top: 20px; right: 20px;
            display: flex; gap: 10px;
            z-index: 100;
        }
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            display: flex; align-items: center; gap: 8px;
            text-decoration: none;
        }
        .btn-primary { background: #1e3a5f; color: #fff; }
        .btn-primary:hover { background: #162d4a; }
        .btn-secondary { background: #f1f5f9; color: #475569; }
        .btn-secondary:hover { background: #e2e8f0; }

        @media print {
            body { padding: 20px 24px; }
            .print-actions { display: none !important; }
            thead tr { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            tbody tr:nth-child(even) { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .summary-card { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

    {{-- Screen-only action buttons --}}
    <div class="print-actions">
        <button class="btn btn-primary" onclick="window.print()">
            🖨 Save as PDF / Print
        </button>
        <a class="btn btn-secondary" href="{{ route('products.index') }}">
            ← Back
        </a>
    </div>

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
            <div class="report-title">📦 Products Inventory Report</div>
            <div class="report-date">Generated: {{ now()->format('d M Y, H:i') }}</div>
            @if($sort !== 'name' || $dir !== 'asc')
                <div class="report-date" style="margin-top:2px;">Sorted by: {{ ucfirst($sort) }} ({{ strtoupper($dir) }})</div>
            @endif
        </div>
    </div>

    {{-- Summary cards --}}
    @php
        $totalStock    = $products->sum('stock');
        $totalValue    = $products->sum(fn($p) => $p->price * $p->stock);
        $outOfStock    = $products->where('stock', '<=', 0)->count();
        $lowStock      = $products->where('stock', '>', 0)->where('stock', '<=', 5)->count();
    @endphp

    <div class="summary-row">
        <div class="summary-card">
            <div class="label">Total Products</div>
            <div class="value">{{ $products->count() }}</div>
            <div class="sub">Across all categories</div>
        </div>
        <div class="summary-card">
            <div class="label">Total Stock Units</div>
            <div class="value">{{ number_format($totalStock) }}</div>
            <div class="sub">Units in inventory</div>
        </div>
        <div class="summary-card">
            <div class="label">Inventory Value</div>
            <div class="value" style="font-size:17px;">LKR {{ number_format($totalValue, 2) }}</div>
            <div class="sub">Cost at current prices</div>
        </div>
        <div class="summary-card">
            <div class="label">Stock Alerts</div>
            <div class="value" style="color: {{ $outOfStock > 0 ? '#dc2626' : ($lowStock > 0 ? '#d97706' : '#16a34a') }}">
                {{ $outOfStock + $lowStock }}
            </div>
            <div class="sub">{{ $outOfStock }} out · {{ $lowStock }} low</div>
        </div>
    </div>

    {{-- Products Table --}}
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product Name</th>
                <th>SKU</th>
                <th>Category</th>
                <th class="right">Price (LKR)</th>
                <th class="center">Stock</th>
                <th class="right">Stock Value (LKR)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($products as $i => $product)
            <tr>
                <td class="mono center">{{ $i + 1 }}</td>
                <td>
                    <span class="product-name">{{ $product->name }}</span>
                    @if($product->description)
                        <div style="font-size:11px;color:#94a3b8;margin-top:2px;">{{ Str::limit($product->description, 60) }}</div>
                    @endif
                </td>
                <td class="mono">{{ $product->sku }}</td>
                <td>
                    @if($product->category)
                        <span class="category-badge">{{ $product->category->name }}</span>
                    @else
                        <span style="color:#cbd5e1;">—</span>
                    @endif
                </td>
                <td class="right price-cell">{{ number_format($product->price, 2) }}</td>
                <td class="center">
                    <span class="{{ $product->stock <= 0 ? 'stock-zero' : ($product->stock <= 5 ? 'stock-low' : 'stock-ok') }}">
                        {{ $product->stock }}
                    </span>
                </td>
                <td class="right" style="color:#475569;">{{ number_format($product->price * $product->stock, 2) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" style="text-align:center;padding:30px;color:#94a3b8;">No products found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Footer --}}
    <div class="report-footer">
        <span>SportIQ POS — Confidential</span>
        <span>{{ $products->count() }} product(s) listed</span>
        <span>Printed: {{ now()->format('d M Y H:i:s') }}</span>
    </div>

</body>
</html>
