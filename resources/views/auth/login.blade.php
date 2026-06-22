<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — SolitNet Billing</title>
    @include('partials.styles')
    <style>
        body { background:linear-gradient(135deg,#0d47a1,#0b2545); min-height:100vh; display:flex; align-items:center; }
        .login-card { max-width:400px; width:100%; border:none; border-radius:1rem; box-shadow:0 12px 40px rgba(0,0,0,.25); }
    </style>
</head>
<body>
<div class="container">
    <div class="mx-auto login-card card">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="fs-2 text-primary"><i class="bi bi-wifi"></i></div>
                <h4 class="fw-bold mb-0">SolitNet Billing</h4>
                <p class="text-muted small">Masuk ke panel admin</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label small">Email / Username</label>
                    <input type="text" name="email" value="{{ old('email') }}" class="form-control" autofocus required>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label small" for="remember">Ingat saya</label>
                </div>
                <button type="submit" class="btn btn-primary w-100">Masuk</button>
            </form>

            <div class="text-center mt-3 small">
                Punya ISP &amp; ingin pakai SolitNet?
                <a href="{{ route('register') }}" class="fw-semibold">Daftar di sini</a>
            </div>

            <hr class="my-4">
            <div class="d-grid gap-2">
                <a href="{{ route('cek-tagihan') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-search"></i> Cek Tagihan (PPPoE)
                </a>
                <a href="{{ route('voucher.status') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-ticket-perforated"></i> Cek Status Voucher Hotspot
                </a>
                <div class="text-muted small text-center">Untuk pelanggan yang ingin cek tagihan / voucher</div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
