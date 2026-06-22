@extends('layouts.portal')
@section('title', 'Riwayat Pembayaran')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="fw-bold mb-0"><i class="bi bi-clock-history"></i> Riwayat Pembayaran</h5>
  <a href="{{ route('portal.dashboard') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left"></i> Dashboard
  </a>
</div>

<div class="portal-card card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Tanggal</th>
          <th>Order ID</th>
          <th>Paket</th>
          <th class="text-end">Jumlah</th>
          <th>Gateway</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @forelse($transactions as $tx)
          <tr>
            <td class="small">{{ $tx->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
            <td class="small text-muted font-monospace">{{ $tx->order_id }}</td>
            <td class="small">{{ $tx->package_name ?? '—' }}</td>
            <td class="text-end">Rp {{ number_format($tx->amount, 0, ',', '.') }}</td>
            <td class="small">{{ strtoupper($tx->gateway) }}</td>
            <td>
              @php
                $badge = match($tx->status->value) {
                    'paid'    => 'success',
                    'pending' => 'warning text-dark',
                    default   => 'secondary',
                };
                $label = match($tx->status->value) {
                    'paid'    => 'Lunas',
                    'pending' => 'Menunggu',
                    default   => ucfirst($tx->status->value),
                };
              @endphp
              <span class="badge bg-{{ $badge }}">{{ $label }}</span>
            </td>
            <td>
              @if($tx->status->value === 'pending' && \Illuminate\Support\Str::startsWith((string) $tx->payment_url, 'https://'))
                <a href="{{ $tx->payment_url }}" target="_blank" class="btn btn-xs btn-primary btn-sm">Bayar</a>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted py-4">Belum ada riwayat pembayaran.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-3">{{ $transactions->links() }}</div>
@endsection
