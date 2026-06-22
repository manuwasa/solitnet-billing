@extends('layouts.admin')
@section('title', $profile ? 'Edit Profile' : 'Tambah Profile')

@section('content')
@include('partials.status')

<div class="card sn-card">
    <div class="card-body">
        <form method="POST" action="{{ $profile ? route('ppp.profiles.update') : route('ppp.profiles.store') }}">
            @csrf
            @if ($profile) @method('PUT') <input type="hidden" name="id" value="{{ $profile['.id'] }}"> @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama <span class="text-danger">*</span></label>
                    <input name="name" class="form-control" value="{{ old('name', $profile['name'] ?? '') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Rate Limit (up/down)</label>
                    <input name="rate_limit" class="form-control" value="{{ old('rate_limit', $profile['rate-limit'] ?? '') }}" placeholder="mis. 5M/10M">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Local Address</label>
                    <input name="local_address" class="form-control" value="{{ old('local_address', $profile['local-address'] ?? '') }}" placeholder="mis. 10.0.0.1">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Remote Address (IP Pool)</label>
                    <select name="remote_address" class="form-select">
                        <option value="">— pilih pool —</option>
                        @foreach ($pools as $pool)
                            <option value="{{ $pool['name'] }}" @selected(old('remote_address', $profile['remote-address'] ?? '')===$pool['name'])>{{ $pool['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Bridge</label>
                    <select name="bridge" class="form-select">
                        <option value="">— tidak ada —</option>
                        @foreach ($bridges as $b)
                            <option value="{{ $b['name'] }}" @selected(old('bridge', $profile['bridge'] ?? '')===$b['name'])>{{ $b['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">DNS Server</label>
                    <input name="dns_server" class="form-control" value="{{ old('dns_server', $profile['dns-server'] ?? '') }}" placeholder="mis. 8.8.8.8,1.1.1.1">
                </div>
            </div>

            <div class="mt-4">
                <button class="btn btn-primary" @disabled(!$connected)>{{ $profile ? 'Simpan Perubahan' : 'Tambah Profile' }}</button>
                <a href="{{ route('ppp.profiles.index') }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
