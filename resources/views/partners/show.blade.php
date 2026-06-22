@extends('layouts.admin')
@section('title', 'Partner: ' . $partner->name)

@section('content')
@if(session('ok'))
  <div class="alert alert-success alert-dismissible py-2"><button type="button" class="btn-close" data-bs-dismiss="alert"></button>{{ session('ok') }}</div>
@endif

<div class="row g-3 mb-4">
  <div class="col-lg-8">
    <div class="card sn-card p-4">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <h5 class="fw-bold mb-1">{{ $partner->name }}</h5>
          <div class="text-muted small"><i class="bi bi-envelope"></i> {{ $partner->email }}</div>
          @if($partner->phone)<div class="text-muted small"><i class="bi bi-phone"></i> {{ $partner->phone }}</div>@endif
          @if($partner->area)<div class="text-muted small"><i class="bi bi-geo-alt"></i> {{ $partner->area }}</div>@endif
        </div>
        <div class="text-end">
          <span class="badge bg-{{ $partner->is_active ? 'success' : 'secondary' }} mb-1">{{ $partner->is_active ? 'Aktif' : 'Nonaktif' }}</span>
          <div class="badge bg-primary">Komisi {{ $partner->commission_pct }}%</div>
        </div>
      </div>
      @if($partner->notes)<div class="mt-2 small text-muted border-top pt-2">{{ $partner->notes }}</div>@endif
    </div>
  </div>
  <div class="col-lg-4">
    <div class="row g-2">
      <div class="col-6"><div class="card sn-card text-center py-3"><div class="fw-bold fs-5 text-warning">Rp {{ number_format($pendingBalance,0,',','.') }}</div><div class="small text-muted">Komisi Pending</div></div></div>
      <div class="col-6"><div class="card sn-card text-center py-3"><div class="fw-bold fs-5 text-success">Rp {{ number_format($paidTotal,0,',','.') }}</div><div class="small text-muted">Total Dibayar</div></div></div>
      <div class="col-12 d-flex gap-2">
        <a href="{{ route('partners.edit', $partner) }}" class="btn btn-sm btn-outline-secondary flex-grow-1"><i class="bi bi-pencil"></i> Edit</a>
        <form method="POST" action="{{ route('partners.mark-paid', $partner) }}" class="flex-grow-1">
          @csrf
          <button class="btn btn-sm btn-success w-100" {{ $pendingBalance <= 0 ? 'disabled' : '' }}>
            <i class="bi bi-check-all"></i> Tandai Lunas
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- Tabs --}}
<ul class="nav nav-tabs mb-3" id="partnerTabs">
  <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-customers">Pelanggan ({{ $customers->total() }})</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-commissions">Komisi</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-add">Tambah Pelanggan</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-manual">Komisi Manual</a></li>
</ul>

<div class="tab-content">
  {{-- Customers tab --}}
  <div class="tab-pane fade show active" id="tab-customers">
    <div class="card sn-card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr><th>Username</th><th>Router</th><th class="text-end">Tagihan</th><th>Catatan</th><th></th></tr>
          </thead>
          <tbody>
            @forelse($customers as $c)
              @php $bc = $billingMap[$c->router_session.':'.$c->ppp_username] ?? null; @endphp
              <tr>
                <td class="fw-semibold">{{ $c->ppp_username }}</td>
                <td class="text-muted">{{ $c->router_session }}</td>
                <td class="text-end">{{ $bc ? 'Rp '.number_format($bc->amount,0,',','.') : '—' }}</td>
                <td class="text-muted">{{ $c->notes ?: '—' }}</td>
                <td>
                  <form method="POST" action="{{ route('partners.customers.remove', [$partner, $c]) }}"
                        onsubmit="return confirm('Hapus pelanggan ini dari partner?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-xs btn-outline-danger btn-sm"><i class="bi bi-x"></i></button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="5" class="text-center text-muted py-3">Belum ada pelanggan terdaftar.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
    <div class="mt-2">{{ $customers->links() }}</div>
  </div>

  {{-- Commissions tab --}}
  <div class="tab-pane fade" id="tab-commissions">
    <div class="card sn-card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr><th>Tanggal</th><th>Tipe</th><th class="text-end">Jumlah</th><th>Catatan</th><th>Status</th></tr>
          </thead>
          <tbody>
            @forelse($commissions as $com)
              <tr>
                <td>{{ $com->created_at->format('d/m/Y') }}</td>
                <td>{{ ucfirst($com->type) }}</td>
                <td class="text-end fw-semibold">Rp {{ number_format($com->amount,0,',','.') }}</td>
                <td class="text-muted">{{ $com->note ?: '—' }}</td>
                <td>
                  @if($com->status->value === 'paid')
                    <span class="badge bg-success">Lunas</span>
                    <div class="text-muted" style="font-size:.7rem">{{ $com->paid_at?->format('d/m/Y') }}</div>
                  @else
                    <span class="badge bg-warning text-dark">Pending</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="5" class="text-center text-muted py-3">Belum ada komisi.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
    <div class="mt-2">{{ $commissions->appends(['tab'=>'commissions'])->links() }}</div>
  </div>

  {{-- Add customer tab --}}
  <div class="tab-pane fade" id="tab-add">
    <div class="card sn-card p-4" style="max-width:480px">
      <h6 class="fw-semibold mb-3">Tambah Pelanggan ke Partner</h6>
      <form method="POST" action="{{ route('partners.customers.assign', $partner) }}">
        @csrf
        <div class="mb-3">
          <label class="form-label fw-semibold">Router Session (ID)</label>
          <input type="text" name="router_session" class="form-control" required placeholder="Numerik ID Router">
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Username PPPoE</label>
          <input type="text" name="ppp_username" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Catatan</label>
          <input type="text" name="notes" class="form-control">
        </div>
        <button class="btn btn-primary btn-sm"><i class="bi bi-plus"></i> Tambahkan</button>
      </form>
    </div>
  </div>

  {{-- Manual commission tab --}}
  <div class="tab-pane fade" id="tab-manual">
    <div class="card sn-card p-4" style="max-width:480px">
      <h6 class="fw-semibold mb-3">Tambah Komisi Manual</h6>
      <form method="POST" action="{{ route('partners.commissions.add', $partner) }}">
        @csrf
        <div class="mb-3">
          <label class="form-label fw-semibold">Jumlah (Rp) <span class="text-danger">*</span></label>
          <input type="number" name="amount" class="form-control" min="0" step="any" required>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Tipe</label>
          <select name="type" class="form-select">
            <option value="manual">Manual</option>
            <option value="adjustment">Adjustment</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Catatan</label>
          <input type="text" name="note" class="form-control">
        </div>
        <button class="btn btn-primary btn-sm"><i class="bi bi-plus"></i> Tambahkan</button>
      </form>
    </div>
  </div>
</div>
@endsection
