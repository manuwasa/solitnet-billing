<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tiket Terkirim — SolitNet</title>
@include('partials.styles')
<style>
body { background: linear-gradient(135deg,#0d47a1,#1976d2); min-height:100vh;
       display:flex; align-items:center; justify-content:center; padding:16px; }
.card { border:none; border-radius:20px; box-shadow:0 12px 40px rgba(0,0,0,.2);
        max-width:420px; width:100%; padding:40px 32px; text-align:center; }
.icon { font-size:56px; }
</style>
</head>
<body>
<div class="card">
  <div class="icon">&#x2705;</div>
  <h3 class="fw-bold mt-3">Tiket Terkirim!</h3>
  <p class="text-muted">Tiket #{{ $ticket->id }} telah kami terima. Tim dukungan kami akan menghubungi Anda segera.</p>
  <div class="bg-light rounded p-3 text-start small my-3">
    <div><strong>ID Tiket:</strong> #{{ $ticket->id }}</div>
    <div><strong>Subjek:</strong> {{ $ticket->subject }}</div>
    <div><strong>Status:</strong> Terbuka</div>
  </div>
  <a href="{{ route('home') }}" class="btn btn-primary w-100">Kembali ke Beranda</a>
</div>
@include('partials.scripts')
</body>
</html>
