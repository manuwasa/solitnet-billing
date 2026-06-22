@extends('layouts.admin')
@section('title', 'Laporan Keuangan')

@push('head')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
@endpush

@section('content')
@include('partials.status')

{{-- Filter bar --}}
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <form method="GET" action="{{ route('reports.financial') }}" class="d-flex gap-2 align-items-center">
    <label class="form-label mb-0 fw-semibold">Tahun:</label>
    <select name="year" class="form-select form-select-sm" onchange="this.form.submit()" style="width:auto">
      @foreach($years as $y)
        <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
      @endforeach
    </select>
  </form>
  <a href="{{ route('reports.financial.export', ['year' => $year]) }}" class="btn btn-sm btn-outline-success">
    <i class="bi bi-download"></i> Export CSV
  </a>
</div>

{{-- KPI cards --}}
<div class="row g-3 mb-4">
  <div class="col-md-3 col-6">
    <div class="card sn-card sn-stat p-3">
      <div class="text-muted small">Total Pendapatan {{ $year }}</div>
      <div class="fw-bold fs-5 text-primary">Rp {{ number_format($grandTotal, 0, ',', '.') }}</div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card sn-card sn-stat p-3" style="border-left-color:#2e7d32">
      <div class="text-muted small">Transaksi Lunas</div>
      <div class="fw-bold fs-5 text-success">{{ number_format($grandCount) }}</div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card sn-card sn-stat p-3" style="border-left-color:#e65100">
      <div class="text-muted small">Rata-rata / Bulan</div>
      <div class="fw-bold fs-5">Rp {{ number_format($grandTotal / 12, 0, ',', '.') }}</div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card sn-card sn-stat p-3" style="border-left-color:#f9a825">
      <div class="text-muted small">Pending (Belum Lunas)</div>
      <div class="fw-bold fs-5 text-warning">Rp {{ number_format($pendingTotal, 0, ',', '.') }}</div>
    </div>
  </div>
</div>

{{-- Chart --}}
<div class="card sn-card mb-4">
  <div class="card-body">
    <h6 class="fw-semibold mb-3">Pendapatan Bulanan {{ $year }}</h6>
    <canvas id="incomeChart" height="90"></canvas>
  </div>
</div>

<div class="row g-3">
  {{-- Monthly breakdown table --}}
  <div class="col-lg-8">
    <div class="card sn-card">
      <div class="card-header"><h6 class="mb-0">Rincian per Bulan</h6></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Bulan</th>
              <th class="text-end">Transaksi</th>
              <th class="text-end">Pendapatan</th>
              <th style="width:200px">Proporsi</th>
            </tr>
          </thead>
          <tbody>
            @php
              $monthNames = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
            @endphp
            @for($m = 1; $m <= 12; $m++)
              <tr>
                <td>{{ $monthNames[$m] }} {{ $year }}</td>
                <td class="text-end">{{ number_format($monthlyCounts[$m]) }}</td>
                <td class="text-end fw-semibold {{ $monthlyTotals[$m] > 0 ? 'text-primary' : 'text-muted' }}">
                  Rp {{ number_format($monthlyTotals[$m], 0, ',', '.') }}
                </td>
                <td>
                  @if($grandTotal > 0)
                    @php $pct = round($monthlyTotals[$m] / $grandTotal * 100, 1); @endphp
                    <div class="progress" style="height:6px">
                      <div class="progress-bar" style="width:{{ $pct }}%"></div>
                    </div>
                    <span class="small text-muted">{{ $pct }}%</span>
                  @endif
                </td>
              </tr>
            @endfor
          </tbody>
          <tfoot class="table-light fw-bold">
            <tr>
              <td>Total</td>
              <td class="text-end">{{ number_format($grandCount) }}</td>
              <td class="text-end text-primary">Rp {{ number_format($grandTotal, 0, ',', '.') }}</td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>

  {{-- Gateway breakdown --}}
  <div class="col-lg-4">
    <div class="card sn-card h-100">
      <div class="card-header"><h6 class="mb-0">Per Gateway</h6></div>
      <div class="card-body">
        @forelse($gatewayTotals as $gw => $total)
          <div class="mb-3">
            <div class="d-flex justify-content-between mb-1">
              <span class="fw-semibold small">{{ $gw }}</span>
              <span class="small text-muted">Rp {{ number_format($total, 0, ',', '.') }}</span>
            </div>
            @if($grandTotal > 0)
              @php $pct = round($total / $grandTotal * 100, 1); @endphp
              <div class="progress" style="height:8px">
                <div class="progress-bar bg-{{ match($gw){
                  'MIDTRANS'=>'primary','XENDIT'=>'success','TRIPAY'=>'warning',default=>'secondary'
                } }}" style="width:{{ $pct }}%"></div>
              </div>
              <div class="small text-muted mt-1">{{ $pct }}%</div>
            @endif
          </div>
        @empty
          <p class="text-muted small">Belum ada transaksi lunas di tahun {{ $year }}.</p>
        @endforelse
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
const labels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
const data   = @json(array_values($monthlyTotals));
new Chart(document.getElementById('incomeChart'), {
  type: 'bar',
  data: {
    labels,
    datasets: [{
      label: 'Pendapatan (Rp)',
      data,
      backgroundColor: 'rgba(13,71,161,.7)',
      borderColor: '#0d47a1',
      borderWidth: 1,
      borderRadius: 4,
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      y: {
        ticks: {
          callback: v => 'Rp ' + (v >= 1e6 ? (v/1e6).toFixed(1)+'jt' : v.toLocaleString('id-ID'))
        }
      }
    }
  }
});
</script>
@endpush
@endsection
