@extends('layouts.admin')
@section('title', 'Manajemen User')

@section('content')
@include('partials.status')

<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0">Akun admin dan operator yang dapat mengakses panel ini.</p>
    <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-person-plus"></i> Tambah User
    </a>
</div>

<div class="card sn-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Dibuat</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($users as $u)
                <tr>
                    <td class="fw-semibold">
                        {{ $u->name }}
                        @if($u->id === auth()->id())
                            <span class="badge bg-secondary ms-1">Anda</span>
                        @endif
                    </td>
                    <td class="text-muted">{{ $u->email }}</td>
                    <td>
                        @foreach($u->roles as $role)
                            <span class="badge {{ $role->name === 'admin' ? 'bg-primary' : 'bg-secondary' }}">
                                {{ $role->name }}
                            </span>
                        @endforeach
                    </td>
                    <td class="text-muted small">{{ $u->created_at->format('d/m/Y') }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil"></i>
                        </a>
                        @if($u->id !== auth()->id())
                        <form method="POST" action="{{ route('users.destroy', $u) }}" class="d-inline"
                              onsubmit="return confirm('Hapus user {{ $u->name }}?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">Belum ada user.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
