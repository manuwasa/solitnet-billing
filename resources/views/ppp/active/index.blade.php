@extends('layouts.admin')
@section('title', 'PPP Active')

@section('content')
@include('partials.status')

<p class="text-muted">Koneksi PPPoE yang sedang aktif{{ $router ? ' di '.$router->session_name : '' }}.</p>

<div class="card sn-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Nama</th><th>Service</th><th>Address</th><th>Caller ID</th><th>Uptime</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse ($active as $a)
                <tr>
                    <td class="fw-semibold">{{ $a['name'] ?? '' }}</td>
                    <td><span class="badge bg-light text-dark">{{ $a['service'] ?? '' }}</span></td>
                    <td class="text-muted">{{ $a['address'] ?? '' }}</td>
                    <td class="text-muted">{{ $a['caller-id'] ?? '' }}</td>
                    <td>{{ $a['uptime'] ?? '' }}</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('ppp.active.destroy') }}" class="d-inline" onsubmit="return confirm('Putus koneksi {{ $a['name'] ?? '' }}?')">
                            @csrf @method('DELETE')
                            <input type="hidden" name="id" value="{{ $a['.id'] }}">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle"></i> Putus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">{{ $connected ? 'Tidak ada koneksi aktif.' : 'Router tidak terhubung.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
