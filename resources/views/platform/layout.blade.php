<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Platform') — SolitNet Platform</title>
@include('partials.styles')
<style>
:root { --pf:#4a148c; --pf2:#6a1b9a; }
body { background:#f4f2f8; }
.pf-nav { background:linear-gradient(120deg,var(--pf),var(--pf2)); }
.pf-nav .navbar-brand, .pf-nav .nav-link { color:#fff !important; }
.pf-nav .nav-link { opacity:.8; }
.pf-nav .nav-link:hover, .pf-nav .nav-link.active { opacity:1; font-weight:600; }
.pf-card { border:none; border-radius:.7rem; box-shadow:0 1px 3px rgba(16,30,64,.08); }
.pf-stat { border-left:4px solid var(--pf2); }
</style>
@stack('head')
</head>
<body>
<nav class="navbar navbar-expand-lg pf-nav px-3 mb-4">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="{{ route('platform.dashboard') }}">
      <i class="bi bi-diagram-3-fill"></i> SolitNet <span style="font-weight:300">Platform</span>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#pfnav">
      <i class="bi bi-list text-white fs-3"></i>
    </button>
    <div class="collapse navbar-collapse" id="pfnav">
      <ul class="navbar-nav me-auto gap-1">
        <li class="nav-item"><a class="nav-link {{ request()->routeIs('platform.dashboard') ? 'active' : '' }}" href="{{ route('platform.dashboard') }}"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link {{ request()->routeIs('platform.tenants.*') ? 'active' : '' }}" href="{{ route('platform.tenants.index') }}"><i class="bi bi-buildings"></i> Tenant (ISP)</a></li>
        <li class="nav-item"><a class="nav-link {{ request()->routeIs('platform.plans.*') ? 'active' : '' }}" href="{{ route('platform.plans.index') }}"><i class="bi bi-box"></i> Paket</a></li>
      </ul>
      <div class="d-flex align-items-center gap-2">
        <span class="text-white opacity-75 small"><i class="bi bi-person-badge"></i> {{ auth()->user()->name }}</span>
        <form method="POST" action="{{ route('logout') }}">@csrf
          <button class="btn btn-sm btn-outline-light"><i class="bi bi-box-arrow-right"></i> Keluar</button>
        </form>
      </div>
    </div>
  </div>
</nav>

<div class="container-fluid px-4">
  @if(session('ok'))<div class="alert alert-success alert-dismissible py-2"><button class="btn-close" data-bs-dismiss="alert"></button>{{ session('ok') }}</div>@endif
  @if(session('err'))<div class="alert alert-danger alert-dismissible py-2"><button class="btn-close" data-bs-dismiss="alert"></button>{{ session('err') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger py-2 small"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  @yield('content')
</div>

@include('partials.scripts')
@stack('scripts')
</body>
</html>
