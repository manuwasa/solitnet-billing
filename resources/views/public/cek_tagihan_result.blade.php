<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tagihan — {{ $customer->ppp_username }} — SolitNet</title>
@include('partials.styles')
<style>
body { background: linear-gradient(135deg,#0d47a1,#00bcd4); min-height: 100vh;
       display: flex; align-items: center; justify-content: center; padding: 16px; }
.card { border: none; border-radius: 20px; box-shadow: 0 12px 40px rgba(0,0,0,.2); max-width: 440px; width:100%; }
.card-header { background: #0d47a1; color: #fff; border-radius: 20px 20px 0 0; padding: 24px; }
.info-row { display: flex; justify-content: space-between; padding: 10px 0;
            border-bottom: 1px solid #f0f0f0; font-size: 14px; }
.info-row:last-child { border-bottom: none; }
.info-label { color: #666; }
.info-value { font-weight: 600; }
.amount-box { background: #e3f2fd; border-radius: 10px; padding: 16px; text-align: center; margin: 16px 0; }
.amount-box .lbl { font-size: 12px; color: #555; }
.amount-box .amt { font-size: 2rem; font-weight: 800; color: #0d47a1; }
.status-badge { padding: 4px 12px; border-radius: 50px; font-size: .8rem; font-weight: 600; }
</style>
</head>
<body>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-start">
    <div>
      <a href="{{ route('cek-tagihan') }}" class="text-white opacity-75 small text-decoration-none">
        <i class="bi bi-arrow-left"></i> Cek Lagi
      </a>
      <h5 class="mt-1 mb-0 fw-bold"><i class="bi bi-person-circle"></i> {{ $customer->ppp_username }}</h5>
    </div>
    @if($tx)
      @php
        $badgeClass = match($tx->status->value) {
          'paid'    => 'bg-success',
          'pending' => 'bg-warning text-dark',
          default   => 'bg-danger',
        };
        $statusLabel = match($tx->status->value) {
          'paid'    => 'Lunas',
          'pending' => 'Belum Bayar',
          'expired' => 'Kadaluarsa',
          default   => ucfirst($tx->status->value),
        };
      @endphp
      <span class="status-badge {{ $badgeClass }}">{{ $statusLabel }}</span>
    @endif
  </div>
  <div class="card-body p-4">
    <div class="info-row">
      <span class="info-label">Paket Aktif</span>
      <span class="info-value">{{ $customer->active_profile ?: '—' }}</span>
    </div>
    <div class="info-row">
      <span class="info-label">Router</span>
      <span class="info-value">{{ $router?->name ?? '—' }}</span>
    </div>

    <div class="amount-box">
      <div class="lbl">Tagihan Bulanan</div>
      <div class="amt">Rp {{ number_format($customer->amount, 0, ',', '.') }}</div>
    </div>

    @if($tx)
      @if($tx->status->value === 'pending' && \Illuminate\Support\Str::startsWith((string) $tx->payment_url, 'https://'))
        <a href="{{ $tx->payment_url }}" class="btn btn-primary w-100 btn-lg mb-2">
          <i class="bi bi-credit-card"></i> Bayar Sekarang
        </a>
      @elseif($tx->status->value === 'pending' && $tx->token)
        <a href="{{ route('payment.show', ['token' => $tx->token]) }}" class="btn btn-primary w-100 btn-lg mb-2">
          <i class="bi bi-credit-card"></i> Bayar Sekarang
        </a>
      @elseif($tx->status->value === 'paid')
        <div class="alert alert-success text-center mb-2">
          <i class="bi bi-check-circle-fill"></i> Tagihan sudah lunas
          @if($tx->paid_at)— {{ $tx->paid_at->format('d/m/Y H:i') }}@endif
        </div>
      @endif
    @endif

    <div class="text-center mt-3">
      <a href="{{ route('tickets.create') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-headset"></i> Butuh Bantuan?
      </a>
    </div>
  </div>
</div>
@include('partials.scripts')
</body>
</html>
