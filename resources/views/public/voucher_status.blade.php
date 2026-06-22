<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Status Voucher — {{ $brand['title'] }}</title>
@include('partials.styles')
<style>
body { background:linear-gradient(135deg,#0d47a1,#0b2545); min-height:100vh; display:flex; align-items:center; }
.status-card { max-width:440px; width:100%; border:none; border-radius:1rem; box-shadow:0 12px 40px rgba(0,0,0,.25); }
</style>
</head>
<body>
<div class="container py-4">
  <div class="mx-auto status-card card">
    <div class="card-body p-4">
      <div class="text-center mb-3">
        @if(!empty($brand['logo']))
          <img src="{{ asset($brand['logo']) }}" alt="logo" style="max-height:48px;margin-bottom:8px">
        @else
          <div class="fs-2 text-primary"><i class="bi bi-wifi"></i></div>
        @endif
        <h5 class="fw-bold mb-0">{{ $brand['title'] }}</h5>
        <p class="text-muted small">Cek Status Voucher</p>
      </div>

      <form method="GET" class="mb-3">
        @if(!empty($t))<input type="hidden" name="t" value="{{ $t }}">@endif
        <div class="input-group">
          <input type="text" name="user" class="form-control" placeholder="Masukkan kode voucher / username"
                 value="{{ $username }}" autofocus required>
          <button class="btn btn-primary"><i class="bi bi-search"></i> Cek</button>
        </div>
      </form>

      @if($error)
        <div class="alert alert-warning py-2 small mb-0"><i class="bi bi-exclamation-triangle"></i> {{ $error }}</div>
      @elseif($user)
        <div class="border rounded p-3">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-bold fs-5">{{ $user['name'] }}</span>
            @if($user['_online'] ?? false)
              <span class="badge bg-success">Online</span>
            @elseif(($user['disabled'] ?? 'false') === 'true')
              <span class="badge bg-danger">Nonaktif</span>
            @else
              <span class="badge bg-secondary">Offline</span>
            @endif
          </div>
          <table class="table table-sm mb-0">
            <tr><td class="text-muted">Profile</td><td class="text-end fw-semibold">{{ $user['profile'] ?? '-' }}</td></tr>
            <tr><td class="text-muted">Masa berlaku s/d</td><td class="text-end fw-semibold">{{ $user['_expiry'] ?? '-' }}</td></tr>
            <tr><td class="text-muted">Waktu terpakai</td><td class="text-end">{{ $user['uptime'] ?? '0s' }}</td></tr>
            @if(!empty($user['limit-uptime']) && $user['limit-uptime'] !== '0')
              <tr><td class="text-muted">Batas waktu</td><td class="text-end">{{ $user['limit-uptime'] }}</td></tr>
            @endif
            @if(!empty($user['bytes-in']) || !empty($user['bytes-out']))
              <tr><td class="text-muted">Data terpakai</td><td class="text-end">
                {{ number_format(((int)($user['bytes-in'] ?? 0) + (int)($user['bytes-out'] ?? 0)) / 1048576, 1, ',', '.') }} MB
              </td></tr>
            @endif
            @if(!empty($user['limit-bytes-total']) && $user['limit-bytes-total'] !== '0')
              <tr><td class="text-muted">Batas data</td><td class="text-end">
                {{ number_format((int)$user['limit-bytes-total'] / 1048576, 0, ',', '.') }} MB
              </td></tr>
            @endif
          </table>
        </div>
        @if(!empty($brand['phone']))
          <div class="text-center mt-3 small text-muted">
            Bantuan: <a href="https://wa.me/{{ preg_replace('/[^0-9]/','',$brand['phone']) }}">{{ $brand['phone'] }}</a>
          </div>
        @endif
      @endif
    </div>
  </div>
</div>
</body>
</html>
