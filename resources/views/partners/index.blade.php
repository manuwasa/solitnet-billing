@extends('layouts.admin')
@section('title', 'Partner / Reseller')

@section('content')
@if(session('ok'))
  <div class="alert alert-success alert-dismissible py-2"><button type="button" class="btn-close" data-bs-dismiss="alert"></button>{{ session('ok') }}</div>
@endif

<div class="d-flex justify-content-end mb-3">
  <a href="{{ route('partners.create') }}" class="btn btn-primary btn-sm">
    <i class="bi bi-plus-lg"></i> Tambah Partner
  </a>
</div>

<div class="card sn-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Nama / Email</th>
          <th>Area</th>
          <th>Komisi</th>
          <th class="text-end">Pelanggan</th>
          <th class="text-end">Komisi Pending</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @forelse($partners as $p)
          <tr>
            <td>
              <div class="fw-semibold">{{ $p->name }}</div>
              <div class="small text-muted">{{ $p->email }}</div>
              @if($p->phone)<div class="small text-muted"><i class="bi bi-phone"></i> {{ $p->phone }}</div>@endif
            </td>
            <td class="small text-muted">{{ $p->area ?: '—' }}</td>
            <td><span class="badge bg-light text-dark border">{{ $p->commission_pct }}%</span></td>
            <td class="text-end">{{ $p->customers_count }}</td>
            <td class="text-end {{ $p->commissions_sum_amount > 0 ? 'text-warning fw-semibold' : 'text-muted' }}">
              Rp {{ number_format($p->commissions_sum_amount ?? 0, 0, ',', '.') }}
            </td>
            <td>
              <span class="badge bg-{{ $p->is_active ? 'success' : 'secondary' }}">
                {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </td>
            <td class="text-end">
              <a href="{{ route('partners.show', $p) }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-eye"></i>
              </a>
              <a href="{{ route('partners.edit', $p) }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-pencil"></i>
              </a>
              <form method="POST" action="{{ route('partners.destroy', $p) }}" class="d-inline"
                    onsubmit="return confirm('Hapus partner {{ $p->name }}?')">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted py-4">Belum ada partner.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-3">{{ $partners->links() }}</div>
@endsection
