@extends('layouts.admin')
@section('title', $profile ? 'Edit Hotspot Profile' : 'Tambah Hotspot Profile')

@section('content')
@include('partials.status')

@php
    $exp = old('expmode', $parsed['expmode'] ?? '');
    $lockSel = old('lockunlock', $parsed['lock'] ?? 'Disable');
@endphp

<div class="card sn-card">
    <div class="card-body">
        <form method="POST" action="{{ $profile ? route('hotspot.profiles.update') : route('hotspot.profiles.store') }}">
            @csrf
            @if ($profile)
                @method('PUT')
                <input type="hidden" name="id" value="{{ $profile['.id'] }}">
                <input type="hidden" name="monid" value="{{ $parsed['monid'] ?? '' }}">
            @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama <span class="text-danger">*</span></label>
                    <input name="name" class="form-control" value="{{ old('name', $profile['name'] ?? '') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Shared Users</label>
                    <input name="sharedusers" class="form-control" value="{{ old('sharedusers', $profile['shared-users'] ?? '1') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Rate Limit [up/down]</label>
                    <input name="ratelimit" class="form-control" value="{{ old('ratelimit', $profile['rate-limit'] ?? '') }}" placeholder="512k/1M">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Mode Kedaluwarsa <span class="text-danger">*</span></label>
                    <select name="expmode" id="expmode" class="form-select" required onchange="toggleValidity()">
                        <option value="0"   @selected($exp==='0' || $exp==='')>None</option>
                        <option value="rem" @selected($exp==='rem')>Remove</option>
                        <option value="ntf" @selected($exp==='ntf')>Notice</option>
                        <option value="remc" @selected($exp==='remc')>Remove &amp; Record</option>
                        <option value="ntfc" @selected($exp==='ntfc')>Notice &amp; Record</option>
                    </select>
                </div>
                <div class="col-md-4" id="validityWrap">
                    <label class="form-label">Validity</label>
                    <input name="validity" id="validity" class="form-control" value="{{ old('validity', $parsed['validity'] ?? '') }}" placeholder="mis. 30d">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Lock User (MAC)</label>
                    <select name="lockunlock" class="form-select">
                        <option value="Disable" @selected($lockSel==='Disable')>Disable</option>
                        <option value="Enable"  @selected($lockSel==='Enable')>Enable</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Harga</label>
                    <input name="price" class="form-control" value="{{ old('price', $parsed['price'] ?? '') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Harga Jual</label>
                    <input name="sprice" class="form-control" value="{{ old('sprice', $parsed['sprice'] ?? '') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Address Pool</label>
                    <select name="ppool" class="form-select">
                        <option value="none">none</option>
                        @foreach ($pools as $pool)
                            <option value="{{ $pool['name'] }}" @selected(($profile['address-pool'] ?? '')===$pool['name'])>{{ $pool['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Parent Queue</label>
                    <select name="parent" class="form-select">
                        <option value="none">none</option>
                        @foreach ($queues as $q)
                            <option value="{{ $q['name'] }}" @selected(($profile['parent-queue'] ?? '')===$q['name'])>{{ $q['name'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="alert alert-light border mt-3 small text-muted">
                <i class="bi bi-info-circle"></i> Mode kedaluwarsa membuat skrip <code>on-login</code> & scheduler "Monitor" otomatis (sama persis dengan Mikhmon lama).
            </div>

            <div class="mt-2">
                <button class="btn btn-primary" @disabled(!$connected)>{{ $profile ? 'Simpan Perubahan' : 'Tambah Profile' }}</button>
                <a href="{{ route('hotspot.profiles.index') }}" class="btn btn-light">Batal</a>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function toggleValidity() {
    const exp = document.getElementById('expmode').value;
    document.getElementById('validityWrap').style.display = (exp === '0') ? 'none' : '';
}
toggleValidity();
</script>
@endpush
@endsection
