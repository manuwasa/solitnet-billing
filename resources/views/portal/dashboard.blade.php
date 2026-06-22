@extends('layouts.portal')
@section('title', 'Dashboard Pelanggan')

@section('content')
{{-- Hero banner --}}
<div class="portal-hero mb-4">
  <div class="row align-items-center g-3">
    <div class="col">
      <div class="small opacity-75 mb-1">Selamat datang,</div>
      <h4 class="fw-bold mb-0">{{ $customer->ppp_username }}</h4>
      @if($customer->phone)
        <div class="small opacity-75"><i class="bi bi-phone"></i> {{ $customer->phone }}</div>
      @endif
    </div>
    <div class="col-auto text-end">
      @if($daysLeft === null)
        <span class="badge bg-white bg-opacity-25 fs-6">Status tidak diketahui</span>
      @elseif($daysLeft <= 0)
        <span class="badge bg-danger fs-6"><i class="bi bi-x-circle"></i> Expired</span>
      @elseif($daysLeft <= 3)
        <span class="badge bg-warning text-dark fs-6"><i class="bi bi-exclamation-triangle"></i> {{ $daysLeft }} hari lagi</span>
      @else
        <span class="badge bg-success fs-6"><i class="bi bi-check-circle"></i> Aktif</span>
      @endif
    </div>
  </div>
</div>

{{-- Stat cards --}}
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="portal-card card h-100 p-3">
      <div class="text-muted small mb-1"><i class="bi bi-diagram-3"></i> Paket / Profil</div>
      <div class="fw-bold fs-5">{{ $currentProfile ?? $customer->active_profile ?? '—' }}</div>
      @if(! $isConnected)<div class="text-muted small">Data dari DB</div>@endif
    </div>
  </div>
  <div class="col-md-4">
    <div class="portal-card card h-100 p-3">
      <div class="text-muted small mb-1"><i class="bi bi-calendar-event"></i> Masa Aktif Berakhir</div>
      @if($expiryLabel)
        <div class="fw-bold fs-5 {{ $daysLeft <= 0 ? 'text-danger' : ($daysLeft <= 3 ? 'text-warning' : '') }}">
          {{ $expiryLabel }}
        </div>
        @if($daysLeft > 0)
          <div class="small text-muted">{{ $daysLeft }} hari lagi</div>
        @endif
      @else
        <div class="fw-bold fs-5 text-muted">—</div>
        <div class="small text-muted">{{ $isConnected ? 'Tidak ada scheduler' : 'Router tidak dapat dihubungi' }}</div>
      @endif
    </div>
  </div>
  <div class="col-md-4">
    <div class="portal-card card h-100 p-3">
      <div class="text-muted small mb-1"><i class="bi bi-cash"></i> Tagihan Bulanan</div>
      <div class="fw-bold fs-5">Rp {{ number_format($customer->amount, 0, ',', '.') }}</div>
    </div>
  </div>
</div>

{{-- Pay Now / up to date --}}
<div class="row g-3 mb-4">
  <div class="col-lg-8">
    <div class="portal-card card p-4">
      <h6 class="fw-semibold mb-3"><i class="bi bi-credit-card"></i> Pembayaran</h6>

      @if($pendingTx && \Illuminate\Support\Str::startsWith((string) $pendingTx->payment_url, 'https://'))
        <div class="alert alert-warning mb-3 py-2">
          <strong>Tagihan menunggu pembayaran</strong> — Klik tombol di bawah untuk melanjutkan.
        </div>
        <a href="{{ $pendingTx->payment_url }}" target="_blank" class="btn btn-primary btn-lg me-2">
          <i class="bi bi-wallet2"></i> Bayar Sekarang
        </a>
        <div class="text-muted small mt-2">
          Order: {{ $pendingTx->order_id }} &middot;
          Rp {{ number_format($pendingTx->amount, 0, ',', '.') }} &middot;
          Via {{ strtoupper($pendingTx->gateway) }}
        </div>
      @elseif($lastPaid)
        <div class="alert alert-success mb-3 py-2">
          <i class="bi bi-check-circle"></i> Pembayaran terakhir berhasil pada {{ $lastPaid->paid_at?->format('d/m/Y H:i') }}
        </div>
        @if($daysLeft !== null && $daysLeft <= 7)
          <p class="text-muted small mb-0">Tagihan Anda akan jatuh tempo dalam {{ max(0, $daysLeft) }} hari. Admin akan mengirim link pembayaran via WhatsApp.</p>
        @else
          <p class="text-muted small mb-0">Tidak ada tagihan aktif saat ini. Link pembayaran akan dikirim via WhatsApp mendekati jatuh tempo.</p>
        @endif
      @else
        <p class="text-muted">Tidak ada tagihan aktif. Link pembayaran akan dikirim via WhatsApp mendekati jatuh tempo.</p>
      @endif
    </div>
  </div>

  <div class="col-lg-4">
    <div class="portal-card card p-4 h-100">
      <h6 class="fw-semibold mb-3"><i class="bi bi-headset"></i> Dukungan</h6>
      @if($openTickets > 0)
        <div class="mb-2">
          <span class="badge bg-warning text-dark">{{ $openTickets }} tiket aktif</span>
        </div>
      @endif
      <p class="text-muted small mb-3">Ada pertanyaan atau masalah? Buka tiket dukungan dan tim kami akan segera membantu.</p>
      <a href="{{ route('portal.tickets') }}" class="btn btn-outline-secondary btn-sm mb-2 d-block">
        <i class="bi bi-list-ul"></i> Lihat Tiket Saya
      </a>
      <a href="{{ route('tickets.create') }}" class="btn btn-outline-primary btn-sm d-block">
        <i class="bi bi-plus"></i> Buka Tiket Baru
      </a>
    </div>
  </div>
</div>

{{-- Last paid transactions snippet --}}
@if($lastPaid)
<div class="portal-card card p-3 mb-3">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="fw-semibold mb-0"><i class="bi bi-clock-history"></i> Pembayaran Terakhir</h6>
    <a href="{{ route('portal.history') }}" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
  </div>
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead class="table-light"><tr><th>Tanggal</th><th>Paket</th><th class="text-end">Jumlah</th><th>Gateway</th><th>Status</th></tr></thead>
      <tbody>
        <tr>
          <td class="small">{{ $lastPaid->paid_at?->format('d/m/Y') ?? '—' }}</td>
          <td class="small">{{ $lastPaid->package_name ?? '—' }}</td>
          <td class="text-end small">Rp {{ number_format($lastPaid->amount, 0, ',', '.') }}</td>
          <td class="small">{{ strtoupper($lastPaid->gateway) }}</td>
          <td><span class="badge bg-success">Lunas</span></td>
        </tr>
      </tbody>
    </table>
  </div>
</div>
@endif

@if(! $isConnected)
  <div class="alert alert-secondary small py-2">
    <i class="bi bi-info-circle"></i> Data jaringan tidak tersedia saat ini (router tidak dapat dihubungi). Informasi pembayaran tetap ditampilkan dari database.
  </div>
@endif
@endsection
