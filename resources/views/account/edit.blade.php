@extends('layouts.admin')
@section('title', 'Profil Akun')

@section('content')
<div class="row justify-content-center">
<div class="col-lg-5">

<div class="card sn-card p-4">
    <h6 class="fw-semibold mb-4"><i class="bi bi-person-circle"></i> Profil Akun Saya</h6>

    @if(session('ok'))
        <div class="alert alert-success py-2">{{ session('ok') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger py-2 small">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="mb-3 p-3 bg-light rounded">
        <div class="small text-muted">Email</div>
        <div class="fw-semibold">{{ $user->email }}</div>
        <div class="small text-muted mt-1">Role:
            @foreach($user->roles as $r)
                <span class="badge {{ $r->name === 'admin' ? 'bg-primary' : 'bg-secondary' }}">{{ $r->name }}</span>
            @endforeach
        </div>
    </div>

    <form method="POST" action="{{ route('account.update') }}">
        @csrf @method('PUT')

        <div class="mb-3">
            <label class="form-label fw-semibold">Nama</label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
        </div>

        <hr>
        <p class="small text-muted mb-3">Isi bagian bawah hanya jika ingin ganti password.</p>

        <div class="mb-3">
            <label class="form-label fw-semibold">Password Saat Ini <span class="text-danger">*</span></label>
            <input type="password" name="current_password" class="form-control" autocomplete="current-password" required>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Password Baru <span class="text-muted fw-normal">(kosongkan jika tidak diubah)</span></label>
            <input type="password" name="password" class="form-control" autocomplete="new-password">
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold">Konfirmasi Password Baru</label>
            <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
        </div>

        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg"></i> Simpan
        </button>
    </form>
</div>

</div>
</div>
@endsection
