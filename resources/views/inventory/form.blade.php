@extends('layouts.admin')
@section('title', isset($item) ? 'Edit Item Inventaris' : 'Tambah Item Inventaris')

@section('content')
<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card sn-card">
      <div class="card-header">
        <h5 class="mb-0">{{ isset($item) ? 'Edit Item: ' . $item->name : 'Tambah Item Baru' }}</h5>
      </div>
      <div class="card-body">
        @if($errors->any())
          <div class="alert alert-danger small">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
          </div>
        @endif
        <form method="POST"
              action="{{ isset($item) ? route('inventory.update', $item) : route('inventory.store') }}">
          @csrf
          @if(isset($item)) @method('PUT') @endif

          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-semibold">Nama Item <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control"
                     value="{{ old('name', $item->name ?? '') }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Kategori</label>
              <input type="text" name="category" class="form-control" list="cat-list"
                     value="{{ old('category', $item->category ?? '') }}"
                     placeholder="Kabel, Perangkat, dll">
              <datalist id="cat-list">
                @foreach($categories as $cat)
                  <option value="{{ $cat }}">
                @endforeach
              </datalist>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold">Satuan</label>
              <input type="text" name="unit" class="form-control"
                     value="{{ old('unit', $item->unit ?? '') }}"
                     placeholder="pcs, m, set">
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold">Stok <span class="text-danger">*</span></label>
              <input type="number" name="quantity" class="form-control" min="0"
                     value="{{ old('quantity', $item->quantity ?? 0) }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Harga Beli (Rp)</label>
              <input type="number" name="cost_price" class="form-control" min="0" step="any"
                     value="{{ old('cost_price', $item->cost_price ?? '') }}" placeholder="0">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Harga Jual (Rp)</label>
              <input type="number" name="sell_price" class="form-control" min="0" step="any"
                     value="{{ old('sell_price', $item->sell_price ?? '') }}" placeholder="0">
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Supplier</label>
              <input type="text" name="supplier" class="form-control"
                     value="{{ old('supplier', $item->supplier ?? '') }}">
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Catatan</label>
              <textarea name="notes" class="form-control" rows="2">{{ old('notes', $item->notes ?? '') }}</textarea>
            </div>
          </div>

          <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-save"></i> {{ isset($item) ? 'Update' : 'Simpan' }}
            </button>
            <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
