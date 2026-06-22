<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar ISP — SolitNet Billing</title>
@include('partials.styles')
<style>
body { background:#f4f6fb; }
.hero { background:linear-gradient(135deg,#0d47a1,#0b2545); color:#fff; padding:40px 0; }
.plan-card { cursor:pointer; border:2px solid #e0e0e0; border-radius:.8rem; transition:.2s; height:100%; }
.plan-card:hover { border-color:#1565c0; }
.plan-card.selected { border-color:#1565c0; box-shadow:0 6px 20px rgba(13,71,161,.15); }
.plan-card .price { font-size:1.5rem; font-weight:800; color:#0d47a1; }
</style>
</head>
<body>
<div class="hero text-center">
  <div class="container">
    <h3 class="fw-bold mb-1"><i class="bi bi-wifi"></i> Daftar SolitNet Billing</h3>
    <p class="mb-0 opacity-75">Kelola ISP Anda — gratis coba 14 hari, tanpa kartu kredit.</p>
  </div>
</div>

<div class="container py-4" style="max-width:920px">
  @if($errors->any())
    <div class="alert alert-danger py-2 small"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
  @endif

  <form method="POST" action="{{ route('register') }}">
    @csrf

    <h6 class="fw-semibold mb-2">1. Pilih Paket</h6>
    <div class="row g-3 mb-4">
      @foreach($plans as $i => $p)
      <div class="col-md-3 col-6">
        <label class="plan-card card p-3 d-block {{ $i===0 ? 'selected' : '' }}" data-plan>
          <input class="form-check-input d-none" type="radio" name="plan_id" value="{{ $p->id }}" {{ old('plan_id', $plans->first()->id)==$p->id ? 'checked' : '' }}>
          <div class="fw-bold">{{ $p->name }}</div>
          <div class="price">Rp {{ number_format($p->price,0,',','.') }}</div>
          <div class="small text-muted mb-2">/{{ $p->billing_period==='yearly'?'tahun':'bulan' }}</div>
          <div class="small">{{ $p->max_routers ?? '∞' }} router · {{ $p->max_customers ?? '∞' }} pelanggan</div>
        </label>
      </div>
      @endforeach
    </div>

    <h6 class="fw-semibold mb-2">2. Data ISP &amp; Akun Admin</h6>
    <div class="card p-4 mb-3">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Nama ISP <span class="text-danger">*</span></label>
          <input type="text" name="company_name" class="form-control" value="{{ old('company_name') }}" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Nama Anda <span class="text-danger">*</span></label>
          <input type="text" name="owner_name" class="form-control" value="{{ old('owner_name') }}" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Email (untuk login) <span class="text-danger">*</span></label>
          <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">No. WhatsApp</label>
          <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx">
        </div>
        <div class="col-md-6">
          <label class="form-label">Password <span class="text-danger">*</span></label>
          <input type="password" name="password" class="form-control" required minlength="6">
        </div>
        <div class="col-md-6">
          <label class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
          <input type="password" name="password_confirmation" class="form-control" required>
        </div>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center">
      <a href="{{ route('login') }}" class="text-muted small"><i class="bi bi-arrow-left"></i> Sudah punya akun? Masuk</a>
      <button class="btn btn-primary btn-lg px-5"><i class="bi bi-rocket-takeoff"></i> Mulai Trial</button>
    </div>
  </form>
</div>

<script>
document.querySelectorAll('[data-plan]').forEach(card => {
  card.addEventListener('click', () => {
    document.querySelectorAll('[data-plan]').forEach(c => c.classList.remove('selected'));
    card.classList.add('selected');
    card.querySelector('input[type=radio]').checked = true;
  });
});
</script>
</body>
</html>
