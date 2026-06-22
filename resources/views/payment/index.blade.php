<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pembayaran Paket Internet — SolitNet</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Segoe UI', Arial, sans-serif;
         background: linear-gradient(135deg, #1a73e8, #0d47a1);
         min-height: 100vh; display: flex; align-items: center;
         justify-content: center; padding: 16px; }
  .card { background: #fff; border-radius: 16px;
          box-shadow: 0 8px 32px rgba(0,0,0,.2);
          max-width: 420px; width: 100%; overflow: hidden; }
  .card-header { background: #1a73e8; color: #fff; padding: 24px; text-align: center; }
  .card-header h1 { font-size: 20px; font-weight: 600; }
  .card-header p  { font-size: 13px; opacity: .85; margin-top: 4px; }
  .card-body { padding: 24px; }
  .info-row { display: flex; justify-content: space-between;
              padding: 10px 0; border-bottom: 1px solid #f0f0f0; font-size: 14px; }
  .info-row:last-child { border-bottom: none; }
  .info-label { color: #666; }
  .info-value { font-weight: 600; color: #222; }
  .amount-box { background: #e8f4fd; border-radius: 8px; padding: 16px;
                margin: 16px 0; text-align: center; }
  .amount-box .label  { font-size: 12px; color: #555; margin-bottom: 4px; }
  .amount-box .amount { font-size: 28px; font-weight: 700; color: #1a73e8; }
  .gw-btn { display: block; width: 100%; padding: 14px; margin: 8px 0;
            border: 2px solid #e0e0e0; border-radius: 10px; background: #fff;
            cursor: pointer; font-size: 15px; font-family: inherit;
            text-align: left; transition: all .2s; }
  .gw-btn:hover { border-color: #1a73e8; background: #f0f7ff; }
  .error-msg { background: #fdecea; color: #c62828; border-radius: 8px;
               padding: 12px; margin-bottom: 16px; font-size: 14px; }
  .footer { text-align: center; padding: 16px; font-size: 12px; color: #999; }
</style>
</head>
<body>
<div class="card">
  <div class="card-header">
    <h1>&#x1F310; Pembayaran Paket Internet</h1>
    <p>Perpanjang langganan WiFi Anda</p>
  </div>
  <div class="card-body">
    @if($error)
      <div class="error-msg">&#x26A0; {{ $error }}</div>
    @endif

    <div class="info-row">
      <span class="info-label">Username</span>
      <span class="info-value">{{ $tx->ppp_username }}</span>
    </div>
    @if($tx->package_name)
    <div class="info-row">
      <span class="info-label">Paket</span>
      <span class="info-value">{{ $tx->package_name }}</span>
    </div>
    @endif

    <div class="amount-box">
      <div class="label">Total Pembayaran</div>
      <div class="amount">Rp {{ number_format($tx->amount, 0, ',', '.') }}</div>
    </div>

    @if(!empty($availableGateways))
    <form method="POST" action="{{ route('payment.show') }}">
      @csrf
      <input type="hidden" name="token" value="{{ $token ?? request('token') }}">
      <p style="font-size:13px;color:#555;margin-bottom:10px;">Pilih metode pembayaran online:</p>
      @php
        $gwLabels = [
          'midtrans' => '💳 Midtrans (VA / QRIS / GoPay / OVO)',
          'xendit'   => '🏦 Xendit (VA / E-Wallet)',
          'tripay'   => '📱 Tripay (QRIS / VA / Alfamart)',
        ];
      @endphp
      @foreach($availableGateways as $gw)
        <button type="submit" name="gateway" value="{{ $gw }}" class="gw-btn">
          {{ $gwLabels[$gw] }}
        </button>
      @endforeach
    </form>
    @endif

    @if($manualEnabled && trim($manualInfo) !== '')
      <div style="background:#fff8e1;border:1px solid #ffe082;border-radius:10px;padding:16px;margin-top:12px;">
        <div style="font-weight:600;margin-bottom:8px;">🏦 Transfer Manual</div>
        <div style="font-size:14px;color:#444;white-space:pre-line;">{{ $manualInfo }}</div>
        <div style="font-size:12px;color:#777;margin-top:10px;border-top:1px dashed #ffe082;padding-top:8px;">
          Nominal: <strong>Rp {{ number_format($tx->amount, 0, ',', '.') }}</strong> &bull;
          Kode: <strong>{{ $tx->order_id }}</strong><br>
          Setelah transfer, layanan diaktifkan admin setelah verifikasi.
        </div>
      </div>
    @endif

    @if(empty($availableGateways) && !($manualEnabled && trim($manualInfo) !== ''))
      <p style="color:#c62828;text-align:center;margin-top:12px">
        Metode pembayaran belum dikonfigurasi. Silakan hubungi admin ISP Anda.
      </p>
    @endif
  </div>
  <div class="footer">&#x1F512; Transaksi aman &bull; Order #{{ $tx->order_id }}</div>
</div>
</body>
</html>
