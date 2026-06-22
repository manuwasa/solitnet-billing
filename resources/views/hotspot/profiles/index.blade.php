@extends('layouts.admin')
@section('title', 'Hotspot User Profiles')

@section('content')
@include('partials.status')

<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('hotspot.profiles.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambah Profile</a>
</div>

<div class="card sn-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Nama</th><th>Shared</th><th>Rate Limit</th><th>Address Pool</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse ($profiles as $p)
                <tr>
                    <td class="fw-semibold">{{ $p['name'] ?? '' }}</td>
                    <td>{{ $p['shared-users'] ?? '1' }}</td>
                    <td>{{ $p['rate-limit'] ?? '—' }}</td>
                    <td>{{ $p['address-pool'] ?? '—' }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('hotspot.profiles.edit', ['id' => $p['.id']]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('hotspot.profiles.destroy') }}" class="d-inline" onsubmit="return confirm('Hapus profile {{ $p['name'] ?? '' }}?')">@csrf @method('DELETE')
                            <input type="hidden" name="id" value="{{ $p['.id'] }}">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">{{ $connected ? 'Tidak ada profile.' : 'Router tidak terhubung.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
