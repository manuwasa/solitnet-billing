@extends('layouts.admin')
@section('title', isset($partner) ? 'Edit Partner' : 'Tambah Partner')

@section('content')
<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card sn-card">
      <div class="card-header">
        <h5 class="mb-0">{{ isset($partner) ? 'Edit Partner: '.$partner->name : 'Tambah Partner Baru' }}</h5>
      </div>
      <div class="card-body">
        @if($errors->any())
          <div class="alert alert-danger small">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
          </div>
        @endif

        <form method="POST"
              action="{{ isset($partner) ? route('partners.update', $partner) : route('partners.store') }}">
          @csrf
          @if(isset($partner)) @method('PUT') @endif

          <h6 class="fw-semibold mb-3 text-muted">Informasi Partner</h6>
          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control"
                     value="{{ old('name', $partner->name ?? '') }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Nomor HP</label>
              <input type="text" name="phone" class="form-control"
                     value="{{ old('phone', $partner->phone ?? '') }}">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Area Coverage</label>
              <input type="text" name="area" class="form-control"
                     value="{{ old('area', $partner->area ?? '') }}"
                     placeholder="Kec. Sukamaju, Kota X">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Komisi (%) <span class="text-danger">*</span></label>
              <div class="input-group">
                <input type="number" name="commission_pct" class="form-control" min="0" max="100" step="0.01"
                       value="{{ old('commission_pct', $partner->commission_pct ?? 10) }}" required>
                <span class="input-group-text">%</span>
              </div>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Catatan</label>
              <textarea name="notes" class="form-control" rows="2">{{ old('notes', $partner->notes ?? '') }}</textarea>
            </div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive"
                       @checked(old('is_active', $partner->is_active ?? true))>
                <label class="form-check-label" for="isActive">Partner Aktif</label>
              </div>
            </div>
          </div>

          <h6 class="fw-semibold mb-3 text-muted">Akun Login Portal</h6>
          <div class="row g-3">
            @if(! isset($partner))
              <div class="col-md-6">
                <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control"
                       value="{{ old('email') }}" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                <input type="password" name="password" class="form-control" required minlength="6">
              </div>
            @else
              <div class="col-md-6">
                <label class="form-label fw-semibold">Email</label>
                <input type="text" class="form-control" value="{{ $partner->email }}" disabled>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Password Baru <span class="text-muted small">(kosongkan jika tidak diubah)</span></label>
                <input type="password" name="password" class="form-control" minlength="6">
              </div>
            @endif
          </div>

          <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-save"></i> {{ isset($partner) ? 'Update' : 'Simpan' }}
            </button>
            <a href="{{ route('partners.index') }}" class="btn btn-outline-secondary">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
