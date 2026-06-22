@extends('layouts.admin')
@section('title', 'DHCP Leases')

@section('content')
@include('partials.status')

<div class="card sn-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Address</th><th>MAC</th><th>Host</th><th>Server</th><th>Status</th><th>Type</th></tr>
            </thead>
            <tbody>
            @forelse ($leases as $l)
                <tr>
                    <td class="fw-semibold">{{ $l['address'] ?? '' }}</td>
                    <td class="small text-muted">{{ $l['mac-address'] ?? '' }}</td>
                    <td>{{ $l['host-name'] ?? '' }}</td>
                    <td>{{ $l['server'] ?? '' }}</td>
                    <td>{{ $l['status'] ?? '' }}</td>
                    <td>@if(($l['dynamic'] ?? '')==='true')<span class="badge bg-secondary">dynamic</span>@else<span class="badge bg-primary">static</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">{{ $connected ? 'Tidak ada lease.' : 'Router tidak terhubung.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
