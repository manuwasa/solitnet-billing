<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Portal Pelanggan') — SolitNet</title>
@include('partials.styles')
<style>
:root { --sn-blue:#0d47a1; --sn-blue2:#1565c0; }
body { background:#f4f6fb; font-family:'Segoe UI',Arial,sans-serif; }
.portal-nav { background:var(--sn-blue); }
.portal-nav .navbar-brand { color:#fff !important; font-weight:700; }
.portal-nav .nav-link { color:rgba(255,255,255,.8) !important; }
.portal-nav .nav-link:hover, .portal-nav .nav-link.active { color:#fff !important; }
.portal-nav .nav-link.active { border-bottom:2px solid rgba(255,255,255,.7); }
.portal-card { border:none; border-radius:.8rem; box-shadow:0 1px 4px rgba(0,0,0,.08); }
.portal-hero { background:linear-gradient(120deg,var(--sn-blue) 0%,var(--sn-blue2) 100%);
               color:#fff; border-radius:.8rem; padding:28px 24px; }
</style>
@stack('head')
</head>
<body>

<nav class="navbar navbar-expand-lg portal-nav px-3">
  <a class="navbar-brand" href="{{ route('portal.dashboard') }}">
    <i class="bi bi-wifi"></i> SolitNet <span style="font-weight:300">Pelanggan</span>
  </a>
  <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#pnav">
    <i class="bi bi-list text-white fs-4"></i>
  </button>
  <div class="collapse navbar-collapse" id="pnav">
    <ul class="navbar-nav me-auto gap-1">
      <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('portal.dashboard') ? 'active' : '' }}"
           href="{{ route('portal.dashboard') }}"><i class="bi bi-speedometer2"></i> Dashboard</a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('portal.history') ? 'active' : '' }}"
           href="{{ route('portal.history') }}"><i class="bi bi-clock-history"></i> Riwayat Bayar</a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('portal.tickets') ? 'active' : '' }}"
           href="{{ route('portal.tickets') }}"><i class="bi bi-headset"></i> Tiket Saya</a>
      </li>
    </ul>
    <div class="d-flex align-items-center gap-2">
      <span class="text-white opacity-75 small">
        <i class="bi bi-person-circle"></i> {{ session('customer_portal.username') }}
      </span>
      <form method="POST" action="{{ route('portal.logout') }}">
        @csrf
        <button class="btn btn-sm btn-outline-light">
          <i class="bi bi-box-arrow-right"></i> Keluar
        </button>
      </form>
    </div>
  </div>
</nav>

<div class="container py-4">
  @if(session('info'))
    <div class="alert alert-info alert-dismissible py-2">
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      {{ session('info') }}
    </div>
  @endif
  @yield('content')
</div>

<footer class="text-center text-muted small py-4">
  &copy; {{ date('Y') }} SolitNet Billing &mdash;
  <a href="{{ route('home') }}" class="text-muted">Beranda</a> &middot;
  <a href="{{ route('tickets.create') }}" class="text-muted">Buka Tiket</a>
</footer>

@include('partials.scripts')
@stack('scripts')
</body>
</html>
