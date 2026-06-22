<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SolitNet Billing</title>
    @include('partials.styles')
    <style>
        :root { --sn-primary:#0d47a1; --sn-primary-2:#1565c0; --sn-sidebar:#0b2545; }
        body { background:#f4f6fb; }
        .sn-sidebar { width:250px; min-height:100vh; height:100vh; overflow-y:auto; background:var(--sn-sidebar); color:#cfd8e8; position:fixed; top:0; left:0; }
        .sn-sidebar .brand { color:#fff; font-weight:700; letter-spacing:.5px; }
        .sn-sidebar a { color:#cfd8e8; text-decoration:none; display:flex; align-items:center; gap:.6rem; padding:.6rem 1.1rem; border-radius:.4rem; font-size:.92rem; }
        .sn-sidebar a:hover { background:rgba(255,255,255,.08); color:#fff; }
        .sn-sidebar a.active { background:var(--sn-primary-2); color:#fff; }
        .sn-sidebar .nav-label { font-size:.7rem; text-transform:uppercase; letter-spacing:.08em; color:#6b86b3; padding:.5rem 1.1rem .2rem; }
        .sn-main { margin-left:250px; }
        .sn-topbar { background:#fff; border-bottom:1px solid #e6e9f0; }
        .sn-card { border:none; border-radius:.7rem; box-shadow:0 1px 3px rgba(16,30,64,.06); }
        .sn-stat { border-left:4px solid var(--sn-primary); }
        @media (max-width: 768px){ .sn-sidebar{ display:none; } .sn-main{ margin-left:0; } }
    </style>
    @stack('head')
</head>
<body>
<div class="sn-sidebar p-2">
    <div class="brand fs-5 px-3 py-3"><i class="bi bi-wifi"></i> SolitNet</div>
    <nav class="nav flex-column">
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="bi bi-speedometer2"></i> Dashboard</a>

        <div class="nav-label">PPPoE</div>
        <a href="{{ route('ppp.secrets.index') }}" class="{{ request()->routeIs('ppp.secrets.*') ? 'active' : '' }}"><i class="bi bi-people"></i> Secrets</a>
        <a href="{{ route('ppp.profiles.index') }}" class="{{ request()->routeIs('ppp.profiles.*') ? 'active' : '' }}"><i class="bi bi-diagram-3"></i> Profiles</a>
        <a href="{{ route('ppp.active.index') }}" class="{{ request()->routeIs('ppp.active.*') ? 'active' : '' }}"><i class="bi bi-broadcast-pin"></i> Active</a>

        <div class="nav-label">Hotspot</div>
        <a href="{{ route('hotspot.users.index') }}" class="{{ request()->routeIs('hotspot.users.*') ? 'active' : '' }}"><i class="bi bi-person-badge"></i> Users</a>
        <a href="{{ route('hotspot.profiles.index') }}" class="{{ request()->routeIs('hotspot.profiles.*') ? 'active' : '' }}"><i class="bi bi-pie-chart"></i> User Profiles</a>
        <a href="{{ route('hotspot.active.index') }}" class="{{ request()->routeIs('hotspot.active.*') ? 'active' : '' }}"><i class="bi bi-wifi"></i> Active</a>
        <a href="{{ route('hotspot.hosts.index') }}" class="{{ request()->routeIs('hotspot.hosts.*') ? 'active' : '' }}"><i class="bi bi-laptop"></i> Hosts</a>
        <a href="{{ route('hotspot.bindings.index') }}" class="{{ request()->routeIs('hotspot.bindings.*') ? 'active' : '' }}"><i class="bi bi-link-45deg"></i> IP Bindings</a>
        <a href="{{ route('hotspot.cookies.index') }}" class="{{ request()->routeIs('hotspot.cookies.*') ? 'active' : '' }}"><i class="bi bi-hourglass-split"></i> Cookies</a>
        <a href="{{ route('hotspot.log') }}" class="{{ request()->routeIs('hotspot.log') ? 'active' : '' }}"><i class="bi bi-journal-code"></i> Log</a>

        <div class="nav-label">Voucher &amp; Laporan</div>
        @feature('vouchers')
        <a href="{{ route('vouchers.index') }}" class="{{ request()->routeIs('vouchers.index') ? 'active' : '' }}"><i class="bi bi-ticket-perforated"></i> Generate Voucher</a>
        <a href="{{ route('vouchers.batches') }}" class="{{ request()->routeIs('vouchers.batches') ? 'active' : '' }}"><i class="bi bi-printer"></i> Cetak Ulang Voucher</a>
        @endfeature
        <a href="{{ route('reports.selling') }}" class="{{ request()->routeIs('reports.selling') ? 'active' : '' }}"><i class="bi bi-cash-stack"></i> Lap. Penjualan</a>
        <a href="{{ route('reports.userlog') }}" class="{{ request()->routeIs('reports.userlog') ? 'active' : '' }}"><i class="bi bi-journal-text"></i> User Log</a>
        <a href="{{ route('reports.financial') }}" class="{{ request()->routeIs('reports.financial*') ? 'active' : '' }}"><i class="bi bi-bar-chart-line"></i> Lap. Keuangan</a>

        <div class="nav-label">Jaringan</div>
        <a href="{{ route('network.map') }}" class="{{ request()->routeIs('network.*') ? 'active' : '' }}"><i class="bi bi-diagram-2"></i> Peta Jaringan</a>

        <div class="nav-label">Billing</div>
        <a href="{{ route('billing.customers') }}" class="{{ request()->routeIs('billing.*') ? 'active' : '' }}"><i class="bi bi-people-fill"></i> Data Pelanggan</a>

        @feature('tickets')
        <div class="nav-label">Tiket &amp; Inventaris</div>
        <a href="{{ route('tickets.index') }}" class="{{ request()->routeIs('tickets.*') ? 'active' : '' }}"><i class="bi bi-headset"></i> Tiket Dukungan</a>
        @endfeature
        @feature('inventory')
        <a href="{{ route('inventory.index') }}" class="{{ request()->routeIs('inventory.*') ? 'active' : '' }}"><i class="bi bi-box-seam"></i> Inventaris</a>
        @endfeature

        {{-- <div class="nav-label">Partner</div>
        <a href="{{ route('partners.index') }}" class="{{ request()->routeIs('partners.*') ? 'active' : '' }}"><i class="bi bi-people-fill"></i> Partner / Reseller</a> --}}

        <div class="nav-label">Portal</div>
        <a href="{{ route('customer-links') }}" class="{{ request()->routeIs('customer-links') ? 'active' : '' }}"><i class="bi bi-link-45deg"></i> Link Pelanggan</a>
        <a href="{{ route('portal.login') }}" class="{{ request()->routeIs('portal.*') ? 'active' : '' }}" target="_blank"><i class="bi bi-person-circle"></i> Portal Pelanggan</a>

        <div class="nav-label">Sistem</div>
        @role('admin')
        <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'active' : '' }}"><i class="bi bi-person-gear"></i> Manajemen User</a>
        @endrole
        <a href="{{ route('routers.index') }}" class="{{ request()->routeIs('routers.*') ? 'active' : '' }}"><i class="bi bi-hdd-network"></i> Router</a>
        <a href="{{ route('system.scheduler.index') }}" class="{{ request()->routeIs('system.scheduler.*') ? 'active' : '' }}"><i class="bi bi-clock-history"></i> Scheduler</a>
        <a href="{{ route('system.dhcp.index') }}" class="{{ request()->routeIs('system.dhcp.*') ? 'active' : '' }}"><i class="bi bi-router"></i> DHCP Leases</a>
        <a href="{{ route('traffic.index') }}" class="{{ request()->routeIs('traffic.*') ? 'active' : '' }}"><i class="bi bi-activity"></i> Traffic Monitor</a>
        @role('admin')
        <a href="{{ route('settings.payment.index') }}" class="{{ request()->routeIs('settings.*') ? 'active' : '' }}"><i class="bi bi-gear"></i> Pengaturan Sistem</a>
        @endrole
    </nav>
</div>

<div class="sn-main">
    <div class="sn-topbar d-flex align-items-center justify-content-between px-4 py-2">
        <h5 class="mb-0 fw-semibold">@yield('title', 'Dashboard')</h5>
        <div class="d-flex align-items-center gap-3">
            @isset($navRouters)
            <div class="dropdown">
                <a class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown" href="#">
                    <i class="bi bi-hdd-network"></i> {{ $activeRouter->session_name ?? 'Pilih Router' }}
                </a>
                <ul class="dropdown-menu">
                    <li><h6 class="dropdown-header">Kelola Router</h6></li>
                    @forelse ($navRouters as $r)
                        <li>
                            <form method="POST" action="{{ route('routers.select', $r) }}">
                                @csrf
                                <button class="dropdown-item {{ optional($activeRouter)->id === $r->id ? 'active' : '' }}" type="submit">
                                    {{ $r->session_name }}
                                </button>
                            </form>
                        </li>
                    @empty
                        <li><span class="dropdown-item-text text-muted small">Belum ada router</span></li>
                    @endforelse
                </ul>
            </div>
            @endisset
        <div class="dropdown">
            <a class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown" href="#">
                <i class="bi bi-person-circle"></i> {{ auth()->user()->name ?? 'User' }}
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text small text-muted">{{ auth()->user()->email ?? '' }}</span></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="{{ route('account.edit') }}"><i class="bi bi-person-gear"></i> Profil & Password</a></li>
                @if(auth()->user()->tenant_id)
                <li><a class="dropdown-item" href="{{ route('tenant.billing') }}"><i class="bi bi-receipt"></i> Langganan & Tagihan</a></li>
                @endif
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right"></i> Keluar</button>
                    </form>
                </li>
            </ul>
        </div>
        </div>
    </div>

    <main class="p-4">
        @yield('content')
    </main>
</div>

@include('partials.scripts')
<script>
// Auto-scroll sidebar to the active menu item (without scrolling the page).
(function () {
    var sb = document.querySelector('.sn-sidebar');
    var active = sb && sb.querySelector('a.active');
    if (sb && active) {
        var target = active.offsetTop - (sb.clientHeight / 2) + (active.offsetHeight / 2);
        sb.scrollTop = Math.max(0, target);
    }
})();
</script>
@stack('scripts')
</body>
</html>
