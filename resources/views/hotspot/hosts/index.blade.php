@extends('layouts.admin')
@section('title', 'Hotspot Hosts')

@section('content')
@include('partials.status')

<form method="GET" class="mb-3">
    <select name="view" class="form-select form-select-sm w-auto d-inline-block" onchange="this.form.submit()">
        <option value="all" @selected($view==='all')>Semua</option>
        <option value="authorized" @selected($view==='authorized')>Authorized</option>
        <option value="bypassed" @selected($view==='bypassed')>Bypassed</option>
    </select>
</form>

<div class="card sn-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>MAC</th><th>Address</th><th>Server</th><th>Auth</th><th>Bypass</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse ($hosts as $h)
                <tr>
                    <td class="small">{{ $h['mac-address'] ?? '' }}</td>
                    <td class="text-muted">{{ $h['address'] ?? '' }}</td>
                    <td>{{ $h['server'] ?? '' }}</td>
                    <td>@if(($h['authorized'] ?? '')==='true')<span class="badge bg-success">yes</span>@else<span class="badge bg-secondary">no</span>@endif</td>
                    <td>@if(($h['bypassed'] ?? '')==='true')<span class="badge bg-info text-dark">yes</span>@else<span class="badge bg-secondary">no</span>@endif</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('hotspot.hosts.destroy') }}" class="d-inline" onsubmit="return confirm('Hapus host?')">@csrf @method('DELETE')
                            <input type="hidden" name="id" value="{{ $h['.id'] }}">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">{{ $connected ? 'Tidak ada host.' : 'Router tidak terhubung.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
