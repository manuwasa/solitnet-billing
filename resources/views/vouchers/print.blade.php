<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Print Voucher</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: Arial, sans-serif; font-size: 10pt; background: #fff; }
@media print {
  .no-print { display: none !important; }
  body { margin: 0; }
}
.toolbar {
  padding: 10px 20px;
  background: #f8f9fa;
  border-bottom: 1px solid #dee2e6;
  display: flex;
  gap: 10px;
  align-items: center;
}
.voucher-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  padding: 16px;
}
.voucher {
  width: 180px;
  border: 2px dashed #555;
  border-radius: 6px;
  padding: 8px 10px;
  page-break-inside: avoid;
}
.voucher-header {
  text-align: center;
  font-size: 9pt;
  font-weight: bold;
  border-bottom: 1px dashed #aaa;
  margin-bottom: 5px;
  padding-bottom: 4px;
}
.voucher-row {
  display: flex;
  justify-content: space-between;
  font-size: 9pt;
  margin-bottom: 2px;
}
.voucher-row .label { color: #666; }
.voucher-row .val { font-weight: bold; }
.voucher-code {
  text-align: center;
  font-size: 14pt;
  font-weight: bold;
  letter-spacing: 2px;
  margin: 6px 0;
  font-family: monospace;
}
.voucher-pass {
  text-align: center;
  font-size: 10pt;
  margin-bottom: 4px;
}
.voucher-footer {
  text-align: center;
  font-size: 7pt;
  color: #888;
  border-top: 1px dashed #aaa;
  margin-top: 4px;
  padding-top: 3px;
}
</style>
</head>
<body>

<div class="toolbar no-print">
  <button onclick="window.print()" style="padding:6px 14px; cursor:pointer;">
    &#128424; Print
  </button>
  <button onclick="window.close()" style="padding:6px 14px; cursor:pointer;">
    Tutup
  </button>
  <span style="margin-left:10px; color:#666; font-size:10pt;">
    {{ count($users) }} voucher — {{ $commt }}
  </span>
</div>

<div class="voucher-grid">
  @foreach($users as $u)
  <div class="voucher">
    <div class="voucher-header">
      @if(!empty($brand['logo']))
        <img src="{{ asset($brand['logo']) }}" alt="logo" style="max-height:24px;display:block;margin:0 auto 3px">
      @endif
      {{ $brand['title'] ?? 'Hotspot' }}
      @if(!empty($lastGen['validity']))
        &bull; {{ $lastGen['validity'] }}
      @endif
    </div>
    <div class="voucher-code">{{ $u['name'] }}</div>
    @if(($u['name'] ?? '') !== ($u['password'] ?? ''))
      <div class="voucher-pass">Pass: <strong>{{ $u['password'] }}</strong></div>
    @endif
    <div class="voucher-row">
      <span class="label">Validity</span>
      <span class="val">{{ $lastGen['validity'] ?? '-' }}</span>
    </div>
    @if(!empty($lastGen['timelimit']) && $lastGen['timelimit'] !== '-')
    <div class="voucher-row">
      <span class="label">Time Limit</span>
      <span class="val">{{ $lastGen['timelimit'] }}</span>
    </div>
    @endif
    @if(!empty($lastGen['datalimit']) && $lastGen['datalimit'] !== '-')
    <div class="voucher-row">
      <span class="label">Data Limit</span>
      <span class="val">{{ $lastGen['datalimit'] }}</span>
    </div>
    @endif
    @if(($brand['show_price'] ?? true) && !empty($lastGen['price']) && $lastGen['price'] !== '0')
    <div class="voucher-row">
      <span class="label">Harga</span>
      <span class="val">{{ $brand['currency'] ?? 'Rp' }} {{ number_format((float)$lastGen['price'], 0, ',', '.') }}</span>
    </div>
    @endif
    <div class="voucher-footer">
      {{ $brand['footer'] ?: $brand['title'] }} &bull; {{ date('d/m/Y') }}
    </div>
  </div>
  @endforeach
</div>

<script>
window.onload = () => window.print();
</script>
</body>
</html>
