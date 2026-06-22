<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Portal Partner') — SolitNet</title>
@include('partials.styles')
<style>
:root { --sn-green:#1b5e20; --sn-green2:#2e7d32; }
body { background:#f4f6fb; font-family:'Segoe UI',Arial,sans-serif; }
.partner-nav { background:var(--sn-green); }
.partner-nav .navbar-brand { color:#fff !important; font-weight:700; }
.partner-nav .nav-link { color:rgba(255,255,255,.8) !important; }
.partner-nav .nav-link:hover, .partner-nav .nav-link.active { color:#fff !important; }
.partner-nav .nav-link.active { border-bottom:2px solid rgba(255,255,255,.7); }
.p-card { border:none; border-radius:.8rem; box-shadow:0 1px 4px rgba(0,0,0,.08); }
.p-hero { background:linear-gradient(120deg,var(--sn-green) 0%,var(--sn-green2) 100%);
          color:#fff; border-radius:.8rem; padding:28px 24px; }
</style>
@stack('head')
</head>
<body>

<nav class="navbar navbar-expand-lg partner-nav px-3">
  <a class="navbar-brand" href="{{ route('partner.dashboard') }}">
    <i class="bi bi-wifi"></i> SolitNet <span style="font-weight:300">Partner</span>
  </a>
  <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#pnav">
    <i class="bi bi-list text-white fs-4"></i>
  </button>
  <div class="collapse navbar-collapse" id="pnav">
    <ul class="navbar-nav me-auto gap-1">
      <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('partner.dashboard') ? 'active' : '' }}"
           href="{{ route('partner.dashboard') }}"><i class="bi bi-speedometer2"></i> Dashboard</a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('partner.customers') ? 'active' : '' }}"
           href="{{ route('partner.customers') }}"><i class="bi bi-people"></i> Pelanggan Saya</a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('partner.commissions') ? 'active' : '' }}"
           href="{{ route('partner.commissions') }}"><i class="bi bi-cash-coin"></i> Komisi Saya</a>
      </li>
    </ul>
    <div class="d-flex align-items-center gap-2">
      <span class="text-white opacity-75 small">
        <i class="bi bi-person-circle"></i> {{ auth()->user()->name }}
      </span>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn btn-sm btn-outline-light">
          <i class="bi bi-box-arrow-right"></i> Keluar
        </button>
      </form>
    </div>
  </div>
</nav>

<div class="container py-4">
  @if(session('ok'))
    <div class="alert alert-success alert-dismissible py-2">
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      {{ session('ok') }}
    </div>
  @endif
  @yield('content')
</div>

<footer class="text-center text-muted small py-4">
  &copy; {{ date('Y') }} SolitNet Billing — Portal Partner
</footer>

@include('partials.scripts')
@stack('scripts')
</body>
</html>
