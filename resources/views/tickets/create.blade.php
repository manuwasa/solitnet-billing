<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Buka Tiket Dukungan — SolitNet</title>
@include('partials.styles')
<style>
body { background: linear-gradient(135deg,#0d47a1,#1976d2); min-height:100vh;
       display:flex; align-items:center; justify-content:center; padding:16px; }
.card { border:none; border-radius:20px; box-shadow:0 12px 40px rgba(0,0,0,.2); max-width:520px; width:100%; }
.card-header { background:#0d47a1; color:#fff; border-radius:20px 20px 0 0; padding:28px; }
</style>
</head>
<body>
<div class="card">
  <div class="card-header">
    <a href="{{ route('home') }}" class="text-white opacity-75 text-decoration-none small"><i class="bi bi-arrow-left"></i> Beranda</a>
    <h4 class="mt-2 mb-0 fw-bold"><i class="bi bi-headset"></i> Buka Tiket Dukungan</h4>
    <p class="mb-0 opacity-75 small">Kami akan merespons tiket Anda segera</p>
  </div>
  <div class="card-body p-4">
    @if($errors->any())
      <div class="alert alert-danger small">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('tickets.store') }}">
      @csrf
      @if(!empty($t))<input type="hidden" name="t" value="{{ $t }}">@endif
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
          <input type="text" name="customer_name" class="form-control" value="{{ old('customer_name') }}" required>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Nomor HP</label>
          <input type="text" name="customer_phone" class="form-control" value="{{ old('customer_phone') }}" placeholder="628xxx">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Username (opsional)</label>
          <input type="text" name="ppp_username" class="form-control" value="{{ old('ppp_username') }}">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Prioritas</label>
          <select name="priority" class="form-select">
            <option value="normal" @selected(old('priority','normal')==='normal')>Normal</option>
            <option value="high"   @selected(old('priority')==='high')>Tinggi</option>
            <option value="low"    @selected(old('priority')==='low')>Rendah</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold">Subjek <span class="text-danger">*</span></label>
          <input type="text" name="subject" class="form-control" value="{{ old('subject') }}" required>
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold">Pesan <span class="text-danger">*</span></label>
          <textarea name="message" class="form-control" rows="4" required
                    placeholder="Jelaskan masalah Anda...">{{ old('message') }}</textarea>
        </div>
      </div>
      <div class="mt-3 d-grid">
        <button type="submit" class="btn btn-primary btn-lg">
          <i class="bi bi-send"></i> Kirim Tiket
        </button>
      </div>
    </form>
  </div>
</div>
@include('partials.scripts')
</body>
</html>
