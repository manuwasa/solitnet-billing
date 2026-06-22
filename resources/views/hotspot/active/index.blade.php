@extends('layouts.admin')
@section('title', 'Hotspot Active')

@section('content')
@include('partials.status')

<div class="card sn-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>User</th><th>Address</th><th>MAC</th><th>Uptime</th><th>Server</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse ($active as $a)
                <tr>
                    <td class="fw-semibold">{{ $a['user'] ?? '' }}</td>
                    <td class="text-muted">{{ $a['address'] ?? '' }}</td>
                    <td class="text-muted small">{{ $a['mac-address'] ?? '' }}</td>
                    <td>{{ $a['uptime'] ?? '' }}</td>
                    <td>{{ $a['server'] ?? '' }}</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('hotspot.active.destroy') }}" class="d-inline" onsubmit="return confirm('Putus {{ $a['user'] ?? '' }}?')">@csrf @method('DELETE')
                            <input type="hidden" name="id" value="{{ $a['.id'] }}">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle"></i> Putus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">{{ $connected ? 'Tidak ada sesi aktif.' : 'Router tidak terhubung.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
