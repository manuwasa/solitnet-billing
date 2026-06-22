@extends('platform.layout')
@section('title', 'Dashboard Platform')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-md-2"><div class="card pf-card pf-stat h-100"><div class="card-body">
        <div class="text-muted small">Total Tenant</div><div class="fs-3 fw-bold">{{ $stats['tenants'] }}</div>
    </div></div></div>
    <div class="col-6 col-md-2"><div class="card pf-card h-100" style="border-left:4px solid #43a047"><div class="card-body">
        <div class="text-muted small">Aktif</div><div class="fs-3 fw-bold text-success">{{ $stats['active'] }}</div>
    </div></div></div>
    <div class="col-6 col-md-2"><div class="card pf-card h-100" style="border-left:4px solid #fb8c00"><div class="card-body">
        <div class="text-muted small">Trial</div><div class="fs-3 fw-bold text-warning">{{ $stats['trial'] }}</div>
    </div></div></div>
    <div class="col-6 col-md-2"><div class="card pf-card h-100" style="border-left:4px solid #e53935"><div class="card-body">
        <div class="text-muted small">Suspended</div><div class="fs-3 fw-bold text-danger">{{ $stats['suspended'] }}</div>
    </div></div></div>
    <div class="col-6 col-md-2"><div class="card pf-card h-100"><div class="card-body">
        <div class="text-muted small">Paket</div><div class="fs-3 fw-bold">{{ $stats['plans'] }}</div>
    </div></div></div>
    <div class="col-6 col-md-2"><div class="card pf-card h-100"><div class="card-body">
        <div class="text-muted small">Total Router</div><div class="fs-3 fw-bold">{{ $stats['routers'] }}</div>
    </div></div></div>
</div>

<div class="card pf-card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-buildings"></i> Tenant Terbaru</span>
        <a href="{{ route('platform.tenants.index') }}" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Nama</th><th>Paket</th><th>Status</th><th>Aktif s/d</th></tr></thead>
            <tbody>
            @forelse($tenants as $t)
                <tr>
                    <td class="fw-semibold"><a href="{{ route('platform.tenants.show', $t) }}">{{ $t->name }}</a></td>
                    <td>{{ $t->plan->name ?? '—' }}</td>
                    <td>@include('platform.tenants._status', ['status' => $t->status])</td>
                    <td class="text-muted small">{{ $t->active_until?->format('d/m/Y') ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada tenant.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Cron & otomatisasi (level platform) --}}
<div class="card pf-card mt-3">
  <div class="card-header bg-white fw-semibold"><i class="bi bi-clock-history"></i> Cron &amp; Otomatisasi</div>
  <div class="card-body small">
    <p class="mb-2">Dijalankan terpusat untuk <strong>semua tenant</strong> oleh cron hosting
      (<code>php artisan schedule:run</code> tiap menit). Diatur sekali saat deploy — bukan per-tenant.</p>
    <ul class="mb-2">
      <li><code>billing:check-expiry</code> — harian 07:00 · isolir &amp; ingatkan pelanggan tiap tenant</li>
      <li><code>tenants:check-subscription</code> — harian 01:00 · suspend tenant yang langganannya habis</li>
      <li>queue worker — proses kirim WA dll</li>
    </ul>
    <div class="d-flex align-items-center gap-2">
      <span>Endpoint manual opsional:</span>
      <code>{{ url('/api/check-expiry') }}?cron_key=…</code>
    </div>
    <div class="text-muted mt-1">
      Kunci diset di <code>.env</code> → <code>BILLING_CRON_KEY</code> (hanya operator hosting).
      Status: {{ config('services.billing.cron_key') ? '✅ terisi' : '⚠️ belum diisi' }}.
    </div>
    <hr>
    <form method="POST" action="{{ route('platform.run-expiry') }}" class="d-flex align-items-center gap-3"
          onsubmit="return confirm('Jalankan expiry check untuk SEMUA tenant sekarang?')">
      @csrf
      <button class="btn btn-warning btn-sm"><i class="bi bi-play-circle"></i> Jalankan Expiry Check Sekarang</button>
      <span class="text-muted">Simulasi cron manual — isolir yang expired &amp; kirim WA, untuk semua tenant.</span>
    </form>
  </div>
</div>
@endsection
