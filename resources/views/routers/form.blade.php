@extends('layouts.admin')
@section('title', $router->exists ? 'Edit Router' : 'Tambah Router')

@section('content')
@include('partials.status')

<div class="card sn-card">
    <div class="card-body">
        <form method="POST" action="{{ $router->exists ? route('routers.update', $router) : route('routers.store') }}">
            @csrf
            @if ($router->exists) @method('PUT') @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama Sesi <span class="text-danger">*</span></label>
                    <input name="session_name" class="form-control" value="{{ old('session_name', $router->session_name) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Host / IP <span class="text-danger">*</span></label>
                    <input name="host" class="form-control" value="{{ old('host', $router->host) }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Port API <span class="text-danger">*</span></label>
                    <input name="port" type="number" class="form-control" value="{{ old('port', $router->port ?? 8728) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">API User <span class="text-danger">*</span></label>
                    <input name="api_user" class="form-control" value="{{ old('api_user', $router->api_user) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">API Password {{ $router->exists ? '(kosongkan jika tidak diubah)' : '' }} @unless($router->exists)<span class="text-danger">*</span>@endunless</label>
                    <input name="api_password" type="password" class="form-control" {{ $router->exists ? '' : 'required' }} autocomplete="new-password">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Hotspot Name</label>
                    <input name="hotspot_name" class="form-control" value="{{ old('hotspot_name', $router->hotspot_name) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">DNS Name</label>
                    <input name="dns_name" class="form-control" value="{{ old('dns_name', $router->dns_name) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Mata Uang</label>
                    <input name="currency" class="form-control" value="{{ old('currency', $router->currency ?? 'Rp') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Auto-reload (dtk)</label>
                    <input name="auto_reload" type="number" class="form-control" value="{{ old('auto_reload', $router->auto_reload ?? 10) }}">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" name="ssl" id="ssl" value="1" @checked(old('ssl', $router->ssl))>
                        <label class="form-check-label" for="ssl">Gunakan SSL (8729)</label>
                    </div>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" name="is_active" id="is_active" value="1" @checked(old('is_active', $router->exists ? $router->is_active : true))>
                        <label class="form-check-label" for="is_active">Aktif</label>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button class="btn btn-primary">{{ $router->exists ? 'Simpan Perubahan' : 'Tambah Router' }}</button>
                <a href="{{ route('routers.index') }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
