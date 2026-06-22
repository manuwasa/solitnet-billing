<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Langganan &amp; Tagihan — {{ $tenant->name }}</title>
@include('partials.styles')
<style>body{background:#f4f6fb}</style>
</head>
<body>
<nav class="navbar bg-white border-bottom px-3 mb-4">
  <span class="navbar-brand fw-bold"><i class="bi bi-wifi text-primary"></i> {{ $tenant->name }}</span>
  <div class="d-flex gap-2">
    @unless($tenant->accessBlocked())
      <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-speedometer2"></i> Dashboard</a>
    @endunless
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-danger"><i class="bi bi-box-arrow-right"></i> Keluar</button></form>
  </div>
</nav>

<div class="container" style="max-width:820px">
  @if(session('ok'))<div class="alert alert-success py-2">{{ session('ok') }}</div>@endif
  @if(session('err'))<div class="alert alert-danger py-2">{{ session('err') }}</div>@endif

  <div class="card mb-3">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div>
        <div class="text-muted small">Paket</div>
        <div class="fs-5 fw-bold">{{ $tenant->plan->name ?? '—' }}</div>
      </div>
      <div class="text-end">
        <div class="text-muted small">Status</div>
        @php $s = $tenant->status->value; @endphp
        <span class="badge bg-{{ $s==='active'?'success':($s==='trial'?'warning text-dark':'danger') }}">{{ ucfirst($s) }}</span>
        @if($tenant->active_until)<div class="small text-muted mt-1">Aktif s/d {{ $tenant->active_until->format('d/m/Y') }}</div>@endif
        @if($tenant->status->value==='trial' && $tenant->trial_ends_at)<div class="small text-muted mt-1">Trial s/d {{ $tenant->trial_ends_at->format('d/m/Y') }}</div>@endif
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header bg-white fw-semibold"><i class="bi bi-receipt"></i> Tagihan Langganan</div>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Tanggal</th><th>Periode</th><th class="text-end">Jumlah</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        @forelse($invoices as $inv)
          <tr>
            <td class="small text-muted">{{ $inv->created_at->format('d/m/Y') }}</td>
            <td class="small">{{ $inv->period_start?->format('d/m/y') }} – {{ $inv->period_end?->format('d/m/y') }}</td>
            <td class="text-end fw-semibold">Rp {{ number_format((float)$inv->amount,0,',','.') }}</td>
            <td>
              @if($inv->status->value==='paid')<span class="badge bg-success">Lunas</span>
              @elseif($inv->status->value==='cancelled')<span class="badge bg-secondary">Batal</span>
              @else<span class="badge bg-warning text-dark">Belum bayar</span>@endif
            </td>
            <td class="text-end">
              @if($inv->status->value==='pending')
                <form method="POST" action="{{ route('tenant.billing.pay', $inv) }}">@csrf
                  <button class="btn btn-sm btn-success"><i class="bi bi-credit-card"></i> Bayar Online</button>
                </form>
              @elseif($inv->status->value==='paid')
                <span class="small text-muted">{{ $inv->paid_at?->format('d/m/Y') }}</span>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="text-center text-muted py-4">Belum ada tagihan. Hubungi SolitNet untuk perpanjangan.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>
  <p class="text-muted small mt-3"><i class="bi bi-info-circle"></i> Pembayaran diproses via payment gateway SolitNet. Setelah bayar, langganan otomatis aktif kembali.</p>
</div>
</body>
</html>
