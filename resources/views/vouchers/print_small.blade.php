<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Print Voucher Small</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: Arial, sans-serif; font-size: 8pt; background: #fff; }
@media print { .no-print { display: none !important; } }
.toolbar { padding: 8px 16px; background: #f8f9fa; border-bottom: 1px solid #dee2e6; display:flex; gap:8px; }
.voucher-grid { display:flex; flex-wrap:wrap; gap:4px; padding:10px; }
.voucher {
  width: 130px;
  border: 1px dashed #666;
  border-radius: 4px;
  padding: 5px 6px;
  page-break-inside: avoid;
}
.voucher-code {
  text-align: center;
  font-size: 11pt;
  font-weight: bold;
  font-family: monospace;
  letter-spacing: 1px;
  margin: 3px 0;
}
.v-row { display: flex; justify-content: space-between; font-size: 7.5pt; }
.v-label { color: #666; }
.v-footer { text-align:center; font-size:6.5pt; color:#aaa; margin-top:3px; }
</style>
</head>
<body>

<div class="toolbar no-print">
  <button onclick="window.print()">&#128424; Print</button>
  <button onclick="window.close()">Tutup</button>
</div>

<div class="voucher-grid">
  @foreach($users as $u)
  <div class="voucher">
    <div style="text-align:center; font-size:7.5pt; font-weight:bold; border-bottom:1px dashed #ccc; padding-bottom:2px; margin-bottom:2px;">
      {{ $brand['title'] ?? ($lastGen['profile'] ?? 'Hotspot') }}
    </div>
    <div class="voucher-code">{{ $u['name'] }}</div>
    @if(($u['name'] ?? '') !== ($u['password'] ?? ''))
      <div style="text-align:center; font-size:7pt;">P: <b>{{ $u['password'] }}</b></div>
    @endif
    <div class="v-row"><span class="v-label">Valid</span><span>{{ $lastGen['validity'] ?? '-' }}</span></div>
    @if(($brand['show_price'] ?? true) && !empty($lastGen['price']) && $lastGen['price'] !== '0')
    <div class="v-row"><span class="v-label">Harga</span><span>{{ $brand['currency'] ?? 'Rp' }} {{ number_format((float)$lastGen['price'], 0, ',', '.') }}</span></div>
    @endif
    <div class="v-footer">{{ $brand['footer'] ?: $brand['title'] }} &bull; {{ date('d/m/Y') }}</div>
  </div>
  @endforeach
</div>

<script>window.onload = () => window.print();</script>
</body>
</html>
