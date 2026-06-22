@extends('layouts.admin')
@section('title', 'Inventaris')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <form method="GET" action="{{ route('inventory.index') }}" class="d-flex gap-2">
    <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama..." value="{{ $q }}">
    <select name="category" class="form-select form-select-sm" style="width:auto">
      <option value="">Semua Kategori</option>
      @foreach($categories as $cat)
        <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
      @endforeach
    </select>
    <button class="btn btn-sm btn-outline-secondary">Filter</button>
  </form>
  <a href="{{ route('inventory.create') }}" class="btn btn-primary btn-sm">
    <i class="bi bi-plus-lg"></i> Tambah Item
  </a>
</div>

@if(session('success'))
  <div class="alert alert-success alert-dismissible py-2"><button type="button" class="btn-close" data-bs-dismiss="alert"></button>{{ session('success') }}</div>
@endif

<div class="row g-3 mb-3">
  <div class="col-md-3 col-6"><div class="card sn-card text-center py-3"><div class="fs-4 fw-bold text-primary">{{ $items->total() }}</div><div class="small text-muted">Total Item</div></div></div>
  <div class="col-md-3 col-6"><div class="card sn-card text-center py-3"><div class="fs-4 fw-bold text-success">{{ $items->sum('quantity') }}</div><div class="small text-muted">Total Stok</div></div></div>
  <div class="col-md-3 col-6"><div class="card sn-card text-center py-3"><div class="fs-4 fw-bold text-warning">{{ $lowStockCount }}</div><div class="small text-muted">Stok Rendah (&lt; 5)</div></div></div>
  <div class="col-md-3 col-6"><div class="card sn-card text-center py-3"><div class="fs-4 fw-bold">{{ $categories->count() }}</div><div class="small text-muted">Kategori</div></div></div>
</div>

<div class="card sn-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Nama Item</th>
          <th>Kategori</th>
          <th>Satuan</th>
          <th class="text-end">Stok</th>
          <th class="text-end">Harga Beli</th>
          <th class="text-end">Harga Jual</th>
          <th>Supplier</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @forelse($items as $item)
          <tr>
            <td>
              <div class="fw-semibold">{{ $item->name }}</div>
              @if($item->notes)<div class="small text-muted">{{ Str::limit($item->notes, 40) }}</div>@endif
            </td>
            <td><span class="badge bg-light text-dark border">{{ $item->category ?: '-' }}</span></td>
            <td>{{ $item->unit ?: '-' }}</td>
            <td class="text-end {{ $item->quantity < 5 ? 'text-danger fw-semibold' : '' }}">
              {{ number_format($item->quantity) }}
            </td>
            <td class="text-end small">{{ $item->cost_price ? 'Rp '.number_format($item->cost_price,0,',','.') : '-' }}</td>
            <td class="text-end small">{{ $item->sell_price ? 'Rp '.number_format($item->sell_price,0,',','.') : '-' }}</td>
            <td class="small text-muted">{{ $item->supplier ?: '-' }}</td>
            <td class="text-end">
              <a href="{{ route('inventory.edit', $item) }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-pencil"></i>
              </a>
              <form method="POST" action="{{ route('inventory.destroy', $item) }}" class="d-inline"
                    onsubmit="return confirm('Hapus item ini?')">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada item inventaris.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-3">{{ $items->appends(request()->query())->links() }}</div>
@endsection
