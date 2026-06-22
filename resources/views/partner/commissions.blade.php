@extends('layouts.partner')
@section('title', 'Komisi Saya')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="fw-bold mb-0"><i class="bi bi-cash-coin"></i> Komisi Saya</h5>
  <a href="{{ route('partner.dashboard') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left"></i> Dashboard
  </a>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-4 col-6">
    <div class="p-card card text-center py-3">
      <div class="fw-bold fs-5 text-warning">Rp {{ number_format($pendingBalance, 0, ',', '.') }}</div>
      <div class="small text-muted">Komisi Pending (belum ditransfer)</div>
    </div>
  </div>
  <div class="col-md-4 col-6">
    <div class="p-card card text-center py-3">
      <div class="fw-bold fs-5 text-success">Rp {{ number_format($paidTotal, 0, ',', '.') }}</div>
      <div class="small text-muted">Total Sudah Diterima</div>
    </div>
  </div>
  <div class="col-md-4 col-6">
    <div class="p-card card text-center py-3">
      <div class="fw-bold fs-5">Rp {{ number_format($pendingBalance + $paidTotal, 0, ',', '.') }}</div>
      <div class="small text-muted">Total Seluruh Komisi</div>
    </div>
  </div>
</div>

<div class="p-card card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Tanggal</th>
          <th>Tipe</th>
          <th class="text-end">Jumlah</th>
          <th>Catatan</th>
          <th>Status</th>
          <th>Tgl Dibayar</th>
        </tr>
      </thead>
      <tbody>
        @forelse($commissions as $com)
          <tr>
            <td class="small">{{ $com->created_at->format('d/m/Y') }}</td>
            <td><span class="badge bg-light text-dark border">{{ ucfirst($com->type) }}</span></td>
            <td class="text-end fw-semibold">Rp {{ number_format($com->amount, 0, ',', '.') }}</td>
            <td class="small text-muted">{{ $com->note ?: '—' }}</td>
            <td>
              @if($com->status->value === 'paid')
                <span class="badge bg-success">Lunas</span>
              @else
                <span class="badge bg-warning text-dark">Pending</span>
              @endif
            </td>
            <td class="small text-muted">{{ $com->paid_at?->format('d/m/Y') ?? '—' }}</td>
          </tr>
        @empty
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada komisi.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-3">{{ $commissions->links() }}</div>

<div class="alert alert-info small mt-3 py-2">
  <i class="bi bi-info-circle"></i>
  Komisi status <strong>Pending</strong> akan ditransfer oleh admin sesuai jadwal yang disepakati.
  Hubungi admin jika ada pertanyaan.
</div>
@endsection
