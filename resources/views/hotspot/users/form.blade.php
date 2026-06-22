@extends('layouts.admin')
@section('title', $user ? 'Edit Hotspot User' : 'Tambah Hotspot User')

@section('content')
@include('partials.status')

<div class="card sn-card">
    <div class="card-body">
        <form method="POST" action="{{ $user ? route('hotspot.users.update') : route('hotspot.users.store') }}">
            @csrf
            @if ($user) @method('PUT') <input type="hidden" name="id" value="{{ $user['.id'] }}"> @endif

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Server</label>
                    <select name="server" class="form-select">
                        <option value="all">all</option>
                        @foreach ($servers as $s)
                            <option value="{{ $s['name'] }}" @selected(($user['server'] ?? '')===$s['name'])>{{ $s['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nama <span class="text-danger">*</span></label>
                    <input name="name" class="form-control" value="{{ old('name', $user['name'] ?? '') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Password {{ $user ? '(kosongkan = tetap)' : '' }}</label>
                    <input name="password" class="form-control" value="{{ old('password', $user['password'] ?? '') }}">
                    <div class="form-text">Jika nama = password → dianggap voucher (vc-).</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Profile <span class="text-danger">*</span></label>
                    <select name="profile" class="form-select" required>
                        @foreach ($profiles as $p)
                            <option value="{{ $p['name'] }}" @selected(old('profile', $user['profile'] ?? '')===$p['name'])>{{ $p['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Limit Uptime</label>
                    <input name="timelimit" class="form-control" value="{{ old('timelimit', $user['limit-uptime'] ?? '') }}" placeholder="mis. 7d, 24h (kosong = unlimited)">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Limit Data</label>
                    <div class="input-group">
                        <input name="datalimit" type="number" step="any" class="form-control" value="{{ old('datalimit') }}" placeholder="kosong = unlimited">
                        <select name="mbgb" class="form-select" style="max-width:90px">
                            <option value="1048576">MB</option>
                            <option value="1073741824">GB</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Comment</label>
                    <input name="comment" class="form-control" value="{{ old('comment') }}">
                </div>
                @if ($user)
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select name="disabled" class="form-select">
                        <option value="no" @selected(($user['disabled'] ?? 'false')!=='true')>Enabled</option>
                        <option value="yes" @selected(($user['disabled'] ?? 'false')==='true')>Disabled</option>
                    </select>
                </div>
                @endif
            </div>

            <div class="mt-4">
                <button class="btn btn-primary" @disabled(!$connected)>{{ $user ? 'Simpan Perubahan' : 'Tambah User' }}</button>
                <a href="{{ route('hotspot.users.index') }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
