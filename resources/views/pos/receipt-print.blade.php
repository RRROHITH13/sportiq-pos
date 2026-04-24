<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Receipt #{{ str_pad($sale->id, 6, '0', STR_PAD_LEFT) }}</title>
<style>
  @page {
    size: 80mm auto;
    margin: 2mm 4mm;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'Courier New', Courier, monospace;
    font-size: 11px;
    width: 72mm;
    color: #000;
  }
  .center  { text-align: center; }
  .left    { text-align: left; }
  .right   { text-align: right; }
  .bold    { font-weight: bold; }
  .big     { font-size: 16px; font-weight: bold; }
  .divider { border-top: 1px dashed #000; margin: 3px 0; }
  .row     { display: flex; justify-content: space-between; }
  .item-name { flex: 1; }
  .item-price { white-space: nowrap; margin-left: 4px; }
  .total-row { font-size: 13px; font-weight: bold; margin-top: 2px; }
</style>
</head>
<body>

  {{-- Store Header --}}
  <div class="center big">{{ $storeName }}</div>
  <div class="center">{{ $storeAddress }}</div>
  @if($storePhone)
  <div class="center">Tel: {{ $storePhone }}</div>
  @endif

  <div class="divider"></div>

  {{-- Receipt Info --}}
  <div>Receipt : #{{ str_pad($sale->id, 6, '0', STR_PAD_LEFT) }}</div>
  <div>Date    : {{ $sale->created_at->format('d/m/Y  H:i') }}</div>
  <div>Cashier : {{ $sale->user->name }}</div>

  <div class="divider"></div>

  {{-- Items --}}
  @foreach($sale->items as $item)
    <div class="bold">{{ mb_substr($item->product->name, 0, 36) }}</div>
    <div class="row">
      <span>  {{ $item->quantity }} x LKR {{ number_format($item->price, 2) }}</span>
      <span>LKR {{ number_format($item->subtotal, 2) }}</span>
    </div>
  @endforeach

  <div class="divider"></div>

  {{-- Totals --}}
  <div class="row total-row">
    <span>SUBTOTAL:</span>
    <span>LKR {{ number_format($sale->total + $sale->discount, 2) }}</span>
  </div>

  @if($sale->discount > 0)
  <div class="row">
    <span>DISCOUNT:</span>
    <span>-LKR {{ number_format($sale->discount, 2) }}</span>
  </div>
  @endif

  <div class="row total-row" style="font-size: 14px;">
    <span>TOTAL:</span>
    <span>LKR {{ number_format($sale->total, 2) }}</span>
  </div>

  @if($sale->payment_method === 'cash')
  <div class="row">
    <span>Cash:</span>
    <span>LKR {{ number_format($sale->amount_tendered, 2) }}</span>
  </div>
  <div class="row">
    <span>Change:</span>
    <span>LKR {{ number_format($sale->change, 2) }}</span>
  </div>
  @else
  <div class="row">
    <span>Payment:</span>
    <span>CARD</span>
  </div>
  @endif

  <div class="divider"></div>

  {{-- Footer --}}
  <div class="center" style="margin-top:4px;">{{ $footer }}</div>

</body>
<script>
  window.onload = function () {
    window.print();
    // Close the popup after print dialog is dismissed
    setTimeout(function () { window.close(); }, 500);
  };
</script>
</html>
