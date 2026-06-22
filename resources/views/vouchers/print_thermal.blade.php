<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Print Thermal Voucher</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Courier New', monospace; font-size: 9pt; background: #fff; width: 58mm; }
@media print { .no-print { display: none !important; } body { width: 58mm; } }
.toolbar { padding: 8px; background: #f8f9fa; border-bottom: 1px solid #dee2e6; display:flex; gap:6px; width:100vw; }
.voucher { width: 58mm; padding: 4px 6px; border-bottom: 1px dashed #ccc; page-break-inside: avoid; }
.center { text-align: center; }
.bold { font-weight: bold; }
.code { font-size: 13pt; font-weight: bold; text-align: center; letter-spacing: 2px; margin: 4px 0; }
.small { font-size: 7.5pt; color: #555; }
.sep { border-top: 1px dashed #aaa; margin: 3px 0; }
</style>
</head>
<body>

<div class="toolbar no-print">
  <button onclick="window.print()">&#128424; Print</button>
  <button onclick="window.close()">Tutup</button>
</div>

@foreach($users as $u)
<div class="voucher">
  @if(!empty($brand['logo']))
    <div class="center"><img src="{{ asset($brand['logo']) }}" alt="logo" style="max-height:30px"></div>
  @endif
  <div class="center bold" style="font-size:10pt;">{{ $brand['title'] ?? 'Hotspot' }}</div>
  <div class="sep"></div>
  <div class="center small">{{ $lastGen['profile'] ?? 'Hotspot' }}</div>
  <div class="code">{{ $u['name'] }}</div>
  @if(($u['name'] ?? '') !== ($u['password'] ?? ''))
    <div class="center small">Password: <b>{{ $u['password'] }}</b></div>
  @endif
  <div class="sep"></div>
  <div class="small">Validity : {{ $lastGen['validity'] ?? '-' }}</div>
  @if(!empty($lastGen['timelimit']) && $lastGen['timelimit'] !== '-')
  <div class="small">Time Limit: {{ $lastGen['timelimit'] }}</div>
  @endif
  @if(!empty($lastGen['datalimit']) && $lastGen['datalimit'] !== '-')
  <div class="small">Data Limit: {{ $lastGen['datalimit'] }}</div>
  @endif
  @if(($brand['show_price'] ?? true) && !empty($lastGen['price']) && $lastGen['price'] !== '0')
  <div class="small">Harga    : {{ $brand['currency'] ?? 'Rp' }} {{ number_format((float)$lastGen['price'], 0, ',', '.') }}</div>
  @endif
  <div class="sep"></div>
  @if(!empty($brand['footer']))
  <div class="center small">{{ $brand['footer'] }}</div>
  @endif
  <div class="center small">{{ date('d/m/Y H:i') }}</div>
</div>
@endforeach

<script>window.onload = () => window.print();</script>
</body>
</html>
