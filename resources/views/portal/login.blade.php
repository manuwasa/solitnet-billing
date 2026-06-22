<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Portal Pelanggan — SolitNet</title>
@include('partials.styles')
<style>
body { background:linear-gradient(135deg,#0d47a1,#1976d2); min-height:100vh;
       display:flex; align-items:center; justify-content:center; padding:16px; }
.card { border:none; border-radius:20px; box-shadow:0 12px 40px rgba(0,0,0,.22);
        max-width:420px; width:100%; }
.card-header { background:#0d47a1; color:#fff; border-radius:20px 20px 0 0; padding:28px; }
</style>
</head>
<body>
<div class="card">
  <div class="card-header text-center">
    <div class="fs-1 mb-2"><i class="bi bi-wifi"></i></div>
    <h4 class="fw-bold mb-0">SolitNet Pelanggan</h4>
    <p class="mb-0 opacity-75 small">Masuk dengan username atau nomor HP</p>
  </div>
  <div class="card-body p-4">
    @if(session('info'))
      <div class="alert alert-info py-2 small">{{ session('info') }}</div>
    @endif
    @if($errors->any())
      <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('portal.login') }}">
      @csrf
      @if(!empty($t))<input type="hidden" name="t" value="{{ $t }}">@endif
      <div class="mb-3">
        <label class="form-label fw-semibold">Username PPPoE atau Nomor HP</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-person"></i></span>
          <input type="text" name="query" class="form-control form-control-lg"
                 value="{{ old('query') }}" autofocus
                 placeholder="pelanggan01 / 0812xxxxxxx">
        </div>
        <div class="form-text">Hubungi admin jika belum terdaftar.</div>
      </div>
      <div class="d-grid">
        <button type="submit" class="btn btn-primary btn-lg">
          <i class="bi bi-box-arrow-in-right"></i> Masuk ke Portal
        </button>
      </div>
    </form>
    <hr class="my-4">
    <div class="d-flex justify-content-center gap-4 small">
      <a href="{{ route('cek-tagihan') }}"><i class="bi bi-search"></i> Cek Tagihan</a>
      <a href="{{ route('tickets.create') }}"><i class="bi bi-headset"></i> Buka Tiket</a>
      <a href="{{ route('home') }}"><i class="bi bi-house"></i> Beranda</a>
    </div>
  </div>
</div>
@include('partials.scripts')
</body>
</html>
