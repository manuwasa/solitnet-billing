@extends('platform.layout')
@section('title', $tenant ? 'Edit Tenant' : 'Tambah Tenant')

@section('content')
<div class="row justify-content-center"><div class="col-lg-7">
<div class="card pf-card p-4">
    <h5 class="fw-semibold mb-4"><i class="bi bi-buildings"></i> {{ $tenant ? 'Edit Tenant: '.$tenant->name : 'Tambah Tenant Baru' }}</h5>

    <form method="POST" action="{{ $tenant ? route('platform.tenants.update', $tenant) : route('platform.tenants.store') }}">
        @csrf
        @if($tenant) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-md-7">
                <label class="form-label fw-semibold">Nama ISP / Tenant <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $tenant->name ?? '') }}" required>
            </div>
            <div class="col-md-5">
                <label class="form-label fw-semibold">Slug (untuk link publik) @if($tenant)<span class="text-danger">*</span>@endif</label>
                <input type="text" name="slug" class="form-control" value="{{ old('slug', $tenant->slug ?? '') }}"
                       placeholder="{{ $tenant ? '' : 'otomatis jika kosong' }}" @if($tenant) required @endif>
                <div class="form-text">Dipakai di link pelanggan, mis. <code>?t=kota-a</code>. Huruf kecil &amp; tanda hubung.</div>
            </div>
            <div class="col-md-7">
                <label class="form-label fw-semibold">Paket <span class="text-danger">*</span></label>
                <select name="plan_id" class="form-select" required>
                    @foreach($plans as $p)
                        <option value="{{ $p->id }}" @selected(old('plan_id', $tenant->plan_id ?? '')==$p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Status</label>
                <select name="status" class="form-select">
                    @foreach(['trial'=>'Trial','active'=>'Aktif','suspended'=>'Suspended'] as $k=>$v)
                        <option value="{{ $k }}" @selected(old('status', $tenant?->status?->value ?? 'trial')===$k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Aktif s/d</label>
                <input type="date" name="active_until" class="form-control" value="{{ old('active_until', optional($tenant->active_until ?? null)->format('Y-m-d')) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">No. HP Owner</label>
                <input type="text" name="owner_phone" class="form-control" value="{{ old('owner_phone', $tenant->owner_phone ?? '') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Nama Owner</label>
                <input type="text" name="owner_name" class="form-control" value="{{ old('owner_name', $tenant->owner_name ?? '') }}">
            </div>
            @if($tenant)
            <div class="col-md-6">
                <label class="form-label fw-semibold">Email Owner</label>
                <input type="email" name="owner_email" class="form-control" value="{{ old('owner_email', $tenant->owner_email ?? '') }}">
            </div>
            @endif

            @unless($tenant)
            {{-- Initial admin account (only on create) --}}
            <div class="col-12"><hr><strong class="small text-muted"><i class="bi bi-person-gear"></i> Akun Admin Pertama Tenant</strong></div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Email Admin <span class="text-danger">*</span></label>
                <input type="email" name="admin_email" class="form-control" value="{{ old('admin_email') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Password Admin <span class="text-danger">*</span></label>
                <input type="text" name="admin_password" class="form-control" value="{{ old('admin_password') }}" required minlength="6">
                <div class="form-text">Akun ini dipakai ISP untuk login & kelola panel mereka.</div>
            </div>
            @endunless
        </div>

        <div class="mt-4 d-flex gap-2">
            <button class="btn" style="background:var(--pf2);color:#fff"><i class="bi bi-check-lg"></i> Simpan</button>
            <a href="{{ route('platform.tenants.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
</div></div>
@endsection
