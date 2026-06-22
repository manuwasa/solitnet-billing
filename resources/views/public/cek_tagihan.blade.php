<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cek Tagihan — SolitNet</title>
@include('partials.styles')
<style>
body { background: linear-gradient(135deg,#0d47a1,#00bcd4); min-height: 100vh;
       display: flex; align-items: center; justify-content: center; padding: 16px; }
.card { border: none; border-radius: 20px; box-shadow: 0 12px 40px rgba(0,0,0,.2); max-width: 440px; width:100%; }
.card-header { background: #0d47a1; color: #fff; border-radius: 20px 20px 0 0; padding: 28px; }
.card-header h4 { font-weight: 700; margin: 0; }
.back-link { color: #fff; text-decoration: none; opacity: .8; font-size: .9rem; }
.back-link:hover { opacity: 1; color: #fff; }
</style>
</head>
<body>
<div class="card">
  <div class="card-header">
    <a href="{{ route('home') }}" class="back-link"><i class="bi bi-arrow-left"></i> Beranda</a>
    <h4 class="mt-2"><i class="bi bi-search"></i> Cek Tagihan</h4>
    <p class="mb-0 opacity-75 small">Masukkan username atau nomor HP untuk melihat tagihan Anda</p>
  </div>
  <div class="card-body p-4">
    @if(session('err'))
      <div class="alert alert-danger alert-sm">{{ session('err') }}</div>
    @endif
    <form method="POST" action="{{ route('cek-tagihan.lookup') }}">
      @csrf
      @if(!empty($t))<input type="hidden" name="t" value="{{ $t }}">@endif
      <div class="mb-3">
        <label class="form-label fw-semibold">Username / Nomor HP</label>
        <input type="text" name="query" class="form-control form-control-lg"
               placeholder="mis. pelanggan01 atau 08123456789"
               value="{{ old('query') }}" required autofocus>
      </div>
      <button type="submit" class="btn btn-primary w-100 btn-lg">
        <i class="bi bi-search"></i> Cari Tagihan
      </button>
    </form>
    <div class="text-center mt-4 small text-muted">
      Butuh bantuan? <a href="{{ route('tickets.create') }}">Buka tiket dukungan</a>
    </div>
  </div>
</div>
@include('partials.scripts')
</body>
</html>
