@extends('layouts.partner')
@section('title', 'Pelanggan Saya')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="fw-bold mb-0"><i class="bi bi-people"></i> Pelanggan Saya</h5>
  <a href="{{ route('partner.dashboard') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left"></i> Dashboard
  </a>
</div>

<div class="p-card card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Username</th>
          <th class="text-end">Tagihan Bulanan</th>
          <th>Pembayaran Terakhir</th>
          <th class="text-end">Jumlah Terakhir</th>
          <th>Status Pembayaran</th>
        </tr>
      </thead>
      <tbody>
        @forelse($customers as $c)
          @php $tx = $lastTxMap[$c->ppp_username] ?? null; @endphp
          <tr>
            <td class="fw-semibold">{{ $c->ppp_username }}</td>
            <td class="text-end text-muted small">
              @php $bc = $billingMap[$c->router_session.':'.$c->ppp_username] ?? null; @endphp
              {{ $bc ? 'Rp '.number_format($bc->amount,0,',','.') : '—' }}
            </td>
            <td class="text-muted small">{{ $tx?->paid_at?->format('d/m/Y H:i') ?? '—' }}</td>
            <td class="text-end small">{{ $tx ? 'Rp '.number_format($tx->amount,0,',','.') : '—' }}</td>
            <td>
              @if($tx)
                <span class="badge bg-success">Lunas</span>
              @else
                <span class="badge bg-secondary">Belum ada</span>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pelanggan terdaftar.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-3">{{ $customers->links() }}</div>
@endsection
