<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pembayaran Berhasil — SolitNet</title>
<style>
  body { font-family: 'Segoe UI',sans-serif; background: linear-gradient(135deg,#1a73e8,#0d47a1);
         min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 16px; }
  .box { background: #fff; border-radius: 16px; box-shadow: 0 8px 32px rgba(0,0,0,.2);
         max-width: 380px; width: 100%; padding: 40px 32px; text-align: center; }
  .icon { font-size: 56px; margin-bottom: 12px; }
  h2   { color: #2e7d32; margin-bottom: 8px; }
  p    { color: #555; font-size: 14px; margin-bottom: 6px; }
  .info { background: #f1f8f2; border-radius: 8px; padding: 12px; margin: 16px 0; font-size: 14px; }
</style>
</head>
<body>
<div class="box">
  <div class="icon">&#x2705;</div>
  <h2>Pembayaran Berhasil!</h2>
  <p>Terima kasih, paket Anda sudah aktif.</p>
  @if($tx)
  <div class="info">
    <strong>{{ $tx->ppp_username }}</strong><br>
    Paket: {{ $tx->package_name }}<br>
    Order: {{ $tx->order_id }}
  </div>
  @endif
  <p style="color:#888;font-size:12px;margin-top:16px;">
    Router akan mengaktifkan koneksi Anda dalam beberapa detik.
  </p>
</div>
</body>
</html>
