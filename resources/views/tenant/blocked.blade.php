<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Langganan — SolitNet</title>
@include('partials.styles')
<style>body{background:linear-gradient(135deg,#b71c1c,#7f0000);min-height:100vh;display:flex;align-items:center}</style>
</head>
<body>
<div class="container">
  <div class="card mx-auto shadow-lg border-0" style="max-width:480px;border-radius:1rem">
    <div class="card-body p-5 text-center">
      <div class="fs-1 text-danger mb-2"><i class="bi bi-exclamation-octagon"></i></div>
      <h4 class="fw-bold">Langganan Tidak Aktif</h4>
      <p class="text-muted">
        @if($tenant && $tenant->isSuspended())
          Akun ISP <strong>{{ $tenant->name }}</strong> sedang <strong>disuspend</strong>.
        @else
          Masa langganan ISP <strong>{{ $tenant->name ?? '' }}</strong> telah <strong>berakhir</strong>.
        @endif
        <br>Silakan hubungi SolitNet untuk mengaktifkan kembali.
      </p>
      @if($tenant && $tenant->active_until)
        <div class="small text-muted mb-3">Berakhir: {{ $tenant->active_until->format('d/m/Y') }}</div>
      @endif
      <a href="{{ route('tenant.billing') }}" class="btn btn-primary">
        <i class="bi bi-credit-card"></i> Lihat Tagihan &amp; Bayar
      </a>
      <a href="https://wa.me/6281234567890" class="btn btn-outline-success" target="_blank">
        <i class="bi bi-whatsapp"></i> Hubungi SolitNet
      </a>
      <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf
        <button class="btn btn-link text-muted"><i class="bi bi-box-arrow-right"></i> Keluar</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
