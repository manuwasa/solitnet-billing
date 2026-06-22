@extends('layouts.admin')
@section('title', isset($user) ? 'Edit User' : 'Tambah User')

@section('content')
<div class="row justify-content-center">
<div class="col-lg-6">

<div class="card sn-card p-4">
    <h6 class="fw-semibold mb-4">
        <i class="bi bi-person-gear"></i>
        {{ isset($user) ? 'Edit User: ' . $user->name : 'Tambah User Baru' }}
    </h6>

    @if($errors->any())
        <div class="alert alert-danger py-2 small">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ isset($user) ? route('users.update', $user) : route('users.store') }}">
        @csrf
        @if(isset($user)) @method('PUT') @endif

        <div class="mb-3">
            <label class="form-label fw-semibold">Nama <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control"
                   value="{{ old('name', $user->name ?? '') }}" required>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control"
                   value="{{ old('email', $user->email ?? '') }}" required>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">
                Password
                @if(isset($user)) <span class="text-muted fw-normal">(kosongkan jika tidak diubah)</span> @else <span class="text-danger">*</span> @endif
            </label>
            <input type="password" name="password" class="form-control"
                   {{ isset($user) ? '' : 'required' }} autocomplete="new-password">
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Konfirmasi Password</label>
            <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
            @php $currentRole = isset($user) ? $user->roles->first()?->name : null; @endphp
            @foreach($roles as $role)
            <div class="form-check">
                <input class="form-check-input" type="radio" name="role"
                       id="role_{{ $role }}" value="{{ $role }}"
                       @if(old('role', $currentRole) === $role) checked @endif
                       @if(isset($user) && $user->id === auth()->id()) disabled @endif>
                <label class="form-check-label" for="role_{{ $role }}">
                    <span class="badge {{ $role === 'admin' ? 'bg-primary' : 'bg-secondary' }}">{{ $role }}</span>
                    @if($role === 'admin')
                        — akses penuh ke semua fitur
                    @else
                        — akses operasional, tidak bisa kelola user
                    @endif
                </label>
            </div>
            @endforeach
            @if(isset($user) && $user->id === auth()->id())
                <input type="hidden" name="role" value="{{ $currentRole }}">
                <div class="text-muted small mt-1">Role tidak bisa diubah untuk akun yang sedang login.</div>
            @endif
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg"></i> {{ isset($user) ? 'Simpan Perubahan' : 'Buat User' }}
            </button>
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>

</div>
</div>
@endsection
