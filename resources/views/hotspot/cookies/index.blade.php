@extends('layouts.admin')
@section('title', 'Hotspot Cookies')

@section('content')
@include('partials.status')

<div class="card sn-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>User</th><th>MAC</th><th>Expires In</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse ($cookies as $c)
                <tr>
                    <td class="fw-semibold">{{ $c['user'] ?? '' }}</td>
                    <td class="small text-muted">{{ $c['mac-address'] ?? '' }}</td>
                    <td>{{ $c['expires-in'] ?? '' }}</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('hotspot.cookies.destroy') }}" class="d-inline" onsubmit="return confirm('Hapus cookie?')">@csrf @method('DELETE')
                            <input type="hidden" name="id" value="{{ $c['.id'] }}">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">{{ $connected ? 'Tidak ada cookie.' : 'Router tidak terhubung.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
