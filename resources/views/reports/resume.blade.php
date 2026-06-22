@extends('layouts.admin')
@section('title', 'Resume Report — ' . $monthLabel)

@section('content')
@include('partials.status')

<div class="card sn-card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0"><i class="bi bi-bar-chart-line"></i> Resume Report — {{ $monthLabel }}</h5>
    <a href="{{ route('reports.selling', ['idbl' => $idbl]) }}" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-arrow-left"></i> Kembali ke Laporan
    </a>
  </div>
  <div class="card-body">
    <p class="text-muted mb-3">
      Total {{ $totalVouchers }} voucher &mdash;
      <strong>Rp {{ number_format($totalIncome, 0, ',', '.') }}</strong>
    </p>
    <canvas id="resumeChart" height="100"></canvas>
  </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('resumeChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: {!! json_encode($chartLabels) !!},
        datasets: [{
            label: 'Pendapatan (Rp)',
            data: {!! json_encode($chartData) !!},
            backgroundColor: 'rgba(13, 110, 253, 0.6)',
            borderColor: 'rgba(13, 110, 253, 1)',
            borderWidth: 1,
            borderRadius: 4,
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: ctx => 'Rp ' + ctx.raw.toLocaleString('id-ID')
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: v => 'Rp ' + v.toLocaleString('id-ID')
                }
            }
        }
    }
});
</script>
@endpush
@endsection
