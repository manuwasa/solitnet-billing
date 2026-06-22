@extends('layouts.admin')
@section('title', 'Dashboard')

@section('content')
{{-- Row 1: billing KPIs --}}
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="card sn-card sn-stat h-100"><div class="card-body">
            <div class="text-muted small"><i class="bi bi-hdd-network"></i> Router</div>
            <div class="fs-3 fw-bold">{{ $stats['routers'] }}</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card sn-card sn-stat h-100"><div class="card-body">
            <div class="text-muted small"><i class="bi bi-people"></i> Pelanggan Billing</div>
            <div class="fs-3 fw-bold">{{ $stats['customers'] }}</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card sn-card sn-stat h-100"><div class="card-body">
            <div class="text-muted small"><i class="bi bi-cash"></i> Pendapatan Hari Ini</div>
            <div class="fs-3 fw-bold">Rp {{ number_format($stats['paid_today'], 0, ',', '.') }}</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card sn-card sn-stat h-100"><div class="card-body">
            <div class="text-muted small"><i class="bi bi-hourglass-split"></i> Transaksi Pending</div>
            <div class="fs-3 fw-bold {{ $stats['pending'] > 0 ? 'text-warning' : '' }}">{{ $stats['pending'] }}</div>
        </div></div>
    </div>
</div>

{{-- Row 2: module KPIs --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card sn-card h-100" style="border-left:4px solid #1565c0"><div class="card-body">
            <div class="text-muted small"><i class="bi bi-bar-chart-line"></i> Pendapatan Bulan Ini</div>
            <div class="fs-4 fw-bold text-primary">Rp {{ number_format($stats['monthly_revenue'], 0, ',', '.') }}</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card sn-card h-100" style="border-left:4px solid {{ $stats['open_tickets'] > 0 ? '#e53935' : '#43a047' }}"><div class="card-body">
            <div class="text-muted small"><i class="bi bi-headset"></i> Tiket Terbuka</div>
            <div class="fs-4 fw-bold {{ $stats['open_tickets'] > 0 ? 'text-danger' : 'text-success' }}">
                {{ $stats['open_tickets'] }}
            </div>
            @if($stats['open_tickets'] > 0)
            <a href="{{ route('tickets.index') }}" class="small text-danger">Lihat tiket &rarr;</a>
            @endif
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card sn-card h-100" style="border-left:4px solid #1b5e20"><div class="card-body">
            <div class="text-muted small"><i class="bi bi-people-fill"></i> Partner Aktif</div>
            <div class="fs-4 fw-bold" style="color:#1b5e20">{{ $stats['partners'] }}</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card sn-card h-100" style="border-left:4px solid {{ $stats['low_stock'] > 0 ? '#f57c00' : '#43a047' }}"><div class="card-body">
            <div class="text-muted small"><i class="bi bi-box-seam"></i> Stok Rendah (< 5)</div>
            <div class="fs-4 fw-bold {{ $stats['low_stock'] > 0 ? 'text-warning' : 'text-success' }}">
                {{ $stats['low_stock'] }}
            </div>
            @if($stats['low_stock'] > 0)
            <a href="{{ route('inventory.index') }}" class="small text-warning">Cek inventaris &rarr;</a>
            @endif
        </div></div>
    </div>
</div>

@isset($live)
@if ($live)
<div class="card sn-card mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-cpu text-primary"></i> Status Router Aktif — {{ $live['identity'] }}
        <span class="badge bg-success ms-2">terhubung</span>
    </div>
    <div class="card-body">
        <div class="row g-3 text-center">
            <div class="col-6 col-md-2"><div class="text-muted small">CPU Load</div><div class="fs-5 fw-bold">{{ $live['cpu_load'] }}%</div></div>
            <div class="col-6 col-md-2"><div class="text-muted small">Uptime</div><div class="fw-bold">{{ $live['uptime'] }}</div></div>
            <div class="col-6 col-md-2"><div class="text-muted small">PPP Secrets</div><div class="fs-5 fw-bold">{{ $live['ppp_secrets'] }}</div></div>
            <div class="col-6 col-md-2"><div class="text-muted small">PPP Active</div><div class="fs-5 fw-bold text-success">{{ $live['ppp_active'] }}</div></div>
            <div class="col-6 col-md-2"><div class="text-muted small">HS Users</div><div class="fs-5 fw-bold">{{ $live['hotspot_users'] }}</div></div>
            <div class="col-6 col-md-2"><div class="text-muted small">HS Active</div><div class="fs-5 fw-bold text-success">{{ $live['hotspot_active'] }}</div></div>
        </div>
        <div class="text-muted small mt-3">RouterOS {{ $live['version'] }} · {{ $live['board'] }}</div>
    </div>
</div>
@else
<div class="alert alert-warning py-2"><i class="bi bi-exclamation-triangle"></i> Router aktif <strong>{{ optional($activeRouter)->session_name ?? '—' }}</strong> tidak terhubung. Statistik live tidak tersedia.</div>
@endif
@endisset

<div class="card sn-card">
    <div class="card-header bg-white fw-semibold d-flex align-items-center justify-content-between">
        <span><i class="bi bi-hdd-network text-primary"></i> Router Terhubung</span>
        <span class="badge bg-light text-muted">diimpor dari konfigurasi lama</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Sesi</th><th>Host</th><th>API User</th><th>Status</th><th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($routers as $router)
                <tr>
                    <td class="fw-semibold">{{ $router->session_name }}</td>
                    <td class="text-muted">{{ $router->host ?: '—' }}:{{ $router->port }}</td>
                    <td>{{ $router->api_user ?: '—' }}</td>
                    <td><span class="badge bg-secondary status-cell" data-id="{{ $router->id }}">belum diuji</span></td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary btn-test"
                                data-url="{{ route('routers.test', $router) }}"
                                @disabled(!$router->host)>
                            <i class="bi bi-plug"></i> Tes Koneksi
                        </button>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada router.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<p class="text-muted small mt-3">
    <i class="bi bi-info-circle"></i> Terakhir diperbarui: {{ now()->format('d M Y H:i') }}
</p>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.btn-test').forEach(btn => {
    btn.addEventListener('click', async () => {
        const row = btn.closest('tr');
        const badge = row.querySelector('.status-cell');
        const original = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        badge.className = 'badge bg-warning text-dark status-cell'; badge.textContent = 'menghubungkan…';
        try {
            const res = await fetch(btn.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            if (data.ok) {
                badge.className = 'badge bg-success status-cell';
                badge.textContent = 'OK: ' + data.identity;
            } else {
                badge.className = 'badge bg-danger status-cell';
                badge.textContent = 'gagal';
                badge.title = data.message || '';
            }
        } catch (e) {
            badge.className = 'badge bg-danger status-cell'; badge.textContent = 'error';
        } finally {
            btn.disabled = false; btn.innerHTML = original;
        }
    });
});
</script>
@endpush
