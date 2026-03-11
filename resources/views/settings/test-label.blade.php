<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Test Label</title>
<style>
  @page { size: 50mm 25mm; margin: 1mm 1.5mm; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Courier New', Courier, monospace; width: 47mm; height: 23mm; overflow: hidden; }
  .label { display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; }
  .name  { font-size: 8px; font-weight: bold; text-transform: uppercase; }
  .code  { font-size: 7px; letter-spacing: 1px; margin-top: 2px; }
  .price { font-size: 9px; font-weight: bold; margin-top: 2px; }
  .bar   { width: 40mm; height: 8mm; background: repeating-linear-gradient(90deg,#000 0,#000 1.5px,#fff 1.5px,#fff 3px); margin: 2px 0; }
</style>
</head>
<body>
<div class="label">
  <div class="name">TEST LABEL — SPORTIQ</div>
  <div class="bar"></div>
  <div class="code">1234567890</div>
  <div class="price">LKR 0.00</div>
</div>
<script>
  window.onload = function () { window.print(); setTimeout(function(){ window.close(); }, 500); };
</script>
</body>
</html>
