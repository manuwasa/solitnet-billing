@extends('layouts.partner')
@section('title', 'Dashboard Partner')

@section('content')
<div class="p-hero mb-4">
  <div class="row align-items-center g-3">
    <div class="col">
      <div class="small opacity-75 mb-1">Portal Partner</div>
      <h4 class="fw-bold mb-0">{{ $partner->name }}</h4>
      <div class="small opacity-75">Area: {{ $partner->area ?: 'Semua area' }}</div>
    </div>
    <div class="col-auto">
      <div class="text-center">
        <div class="fs-4 fw-bold">{{ $partner->commission_pct }}%</div>
        <div class="small opacity-75">Komisi per transaksi</div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-3 col-6">
    <div class="p-card card text-center py-3">
      <div class="fw-bold fs-4 text-primary">{{ $totalCustomers }}</div>
      <div class="small text-muted">Total Pelanggan</div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="p-card card text-center py-3">
      <div class="fw-bold fs-4 text-warning">Rp {{ number_format($pendingBalance, 0, ',', '.') }}</div>
      <div class="small text-muted">Komisi Pending</div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="p-card card text-center py-3">
      <div class="fw-bold fs-4 text-success">Rp {{ number_format($paidTotal, 0, ',', '.') }}</div>
      <div class="small text-muted">Total Diterima</div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="p-card card text-center py-3">
      <div class="fw-bold fs-4">Rp {{ number_format($pendingBalance + $paidTotal, 0, ',', '.') }}</div>
      <div class="small text-muted">Total Komisi</div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="p-card card p-3">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="fw-semibold mb-0"><i class="bi bi-cash-coin"></i> Komisi Terbaru</h6>
        <a href="{{ route('partner.commissions') }}" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 small">
          <thead class="table-light"><tr><th>Tanggal</th><th>Catatan</th><th class="text-end">Jumlah</th><th>Status</th></tr></thead>
          <tbody>
            @forelse($recentCommissions as $com)
              <tr>
                <td>{{ $com->created_at->format('d/m/Y') }}</td>
                <td class="text-muted">{{ Str::limit($com->note, 30) ?: '—' }}</td>
                <td class="text-end fw-semibold">Rp {{ number_format($com->amount, 0, ',', '.') }}</td>
                <td><span class="badge bg-{{ $com->status->value === 'paid' ? 'success' : 'warning text-dark' }}">{{ $com->status->value === 'paid' ? 'Lunas' : 'Pending' }}</span></td>
              </tr>
            @empty
              <tr><td colspan="4" class="text-center text-muted py-2">Belum ada komisi.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="p-card card p-3">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="fw-semibold mb-0"><i class="bi bi-clock-history"></i> Pembayaran Pelanggan Terbaru</h6>
        <a href="{{ route('partner.customers') }}" class="btn btn-sm btn-outline-secondary">Pelanggan</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 small">
          <thead class="table-light"><tr><th>Username</th><th>Paket</th><th class="text-end">Jumlah</th><th>Tanggal</th></tr></thead>
          <tbody>
            @forelse($recentTx as $tx)
              <tr>
                <td class="fw-semibold">{{ $tx->ppp_username }}</td>
                <td class="text-muted">{{ $tx->package_name ?: '—' }}</td>
                <td class="text-end">Rp {{ number_format($tx->amount, 0, ',', '.') }}</td>
                <td class="text-muted">{{ $tx->paid_at?->format('d/m/Y') }}</td>
              </tr>
            @empty
              <tr><td colspan="4" class="text-center text-muted py-2">Belum ada pembayaran.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
