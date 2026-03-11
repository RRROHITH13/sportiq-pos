<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Label - {{ $product->name }}</title>
<style>
  @page {
    size: 50mm 25mm;
    margin: 0;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  html, body {
    width: 50mm;
    height: 25mm;
    overflow: hidden;
  }
  .label {
    width: 50mm;
    height: 25mm;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 1mm 1.5mm;
    page-break-after: always;
    page-break-inside: avoid;
  }
  .product-name {
    font-family: 'Courier New', Courier, monospace;
    font-size: 7.5pt;
    font-weight: bold;
    text-align: center;
    text-transform: uppercase;
    width: 100%;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
    line-height: 1.1;
    margin-bottom: 0.8mm;
  }
  .barcode-img {
    display: block;
    width: 46mm;
    height: 10mm;
    object-fit: fill;
    image-rendering: pixelated;
  }
  .barcode-text {
    font-family: 'Courier New', Courier, monospace;
    font-size: 6pt;
    text-align: center;
    letter-spacing: 0.5px;
    margin-top: 0.3mm;
    line-height: 1;
  }
  .price {
    font-family: 'Courier New', Courier, monospace;
    font-size: 8pt;
    font-weight: bold;
    text-align: center;
    margin-top: 0.5mm;
    line-height: 1;
  }

  @media print {
    @page {
      size: 50mm 25mm;
      margin: 0;
    }
    html, body {
      width: 50mm;
      height: 25mm;
    }
  }
</style>
</head>
<body>

@for($i = 0; $i < $copies; $i++)
<div class="label">
  <div class="product-name">{{ $product->name }}</div>
  <img class="barcode-img"
       src="{{ route('barcode', $product->barcode) }}"
       alt="{{ $product->barcode }}"
       width="174"
       height="38">
  <div class="barcode-text">{{ $product->barcode }}</div>
  <div class="price">LKR {{ number_format($product->price, 2) }}</div>
</div>
@endfor

</body>
<script>
  // Wait for ALL images to load before printing
  var images = document.querySelectorAll('img');
  var loaded = 0;
  var total  = images.length;

  function tryPrint() {
    loaded++;
    if (loaded >= total) {
      // Small delay lets browser fully render at print DPI
      setTimeout(function () {
        window.print();
        setTimeout(function () { window.close(); }, 800);
      }, 150);
    }
  }

  if (total === 0) {
    setTimeout(function () { window.print(); setTimeout(function(){ window.close(); }, 800); }, 150);
  } else {
    images.forEach(function (img) {
      if (img.complete) {
        tryPrint();
      } else {
        img.addEventListener('load',  tryPrint);
        img.addEventListener('error', tryPrint); // still print even if barcode fails
      }
    });
  }
</script>
</html>
