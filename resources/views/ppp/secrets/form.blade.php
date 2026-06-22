@extends('layouts.admin')
@section('title', $secret ? 'Edit Secret' : 'Tambah Secret')

@section('content')
@include('partials.status')

<div class="card sn-card">
    <div class="card-body">
        <form method="POST" action="{{ $secret ? route('ppp.secrets.update') : route('ppp.secrets.store') }}">
            @csrf
            @if ($secret) @method('PUT') <input type="hidden" name="id" value="{{ $secret['.id'] }}"> @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama <span class="text-danger">*</span></label>
                    <input name="name" class="form-control" value="{{ old('name', $secret['name'] ?? '') }}" required>
                    <div class="form-text">Spasi akan diganti dengan tanda hubung (-).</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Password {{ $secret ? '(kosongkan jika tidak diubah)' : '' }} @unless($secret)<span class="text-danger">*</span>@endunless</label>
                    <input name="password" class="form-control" value="{{ old('password') }}" {{ $secret ? '' : 'required' }}>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Service</label>
                    <select name="service" class="form-select">
                        @foreach ($services as $svc)
                            <option value="{{ $svc }}" @selected(old('service', $secret['service'] ?? 'pppoe')===$svc)>{{ $svc }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Profile <span class="text-danger">*</span></label>
                    <select name="profile" class="form-select" required>
                        @foreach ($profiles as $p)
                            <option value="{{ $p['name'] }}" @selected(old('profile', $secret['profile'] ?? '')===$p['name'])>{{ $p['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Caller ID</label>
                    <input name="callerid" class="form-control" value="{{ old('callerid', $secret['caller-id'] ?? '') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Masa Aktif (interval) @unless($secret)<span class="text-danger">*</span>@endunless</label>
                    <input name="interval" class="form-control" value="{{ old('interval', $secret['_interval'] ?? '30d') }}" {{ $secret ? '' : 'required' }} placeholder="mis. 30d, 1y">
                    <div class="form-text">Scheduler menonaktifkan secret saat masa aktif habis.</div>
                </div>
            </div>

            <div class="mt-4">
                <button class="btn btn-primary" @disabled(!$connected)>{{ $secret ? 'Simpan Perubahan' : 'Tambah Secret' }}</button>
                <a href="{{ route('ppp.secrets.index') }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
