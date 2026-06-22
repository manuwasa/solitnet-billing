@extends('layouts.admin')
@section('title', 'Traffic Monitor')

@section('content')
@include('partials.status')

<div class="card sn-card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0"><i class="bi bi-activity"></i> Traffic Monitor</h5>
    <div class="d-flex gap-2 align-items-center">
      <label class="form-label mb-0 text-muted small me-1">Interface:</label>
      <select id="ifaceSelect" class="form-select form-select-sm" style="width:auto" onchange="changeIface()">
        @foreach($interfaces as $iface)
          @if(!isset($iface['dynamic']) || $iface['dynamic'] !== 'true')
            <option value="{{ $iface['name'] }}">{{ $iface['name'] }} ({{ $iface['type'] ?? '' }})</option>
          @endif
        @endforeach
      </select>
      <button id="toggleBtn" class="btn btn-sm btn-success" onclick="toggleMonitor()">
        <i class="bi bi-play-fill"></i> Mulai
      </button>
    </div>
  </div>
  <div class="card-body">
    @if(!$connected)
      <div class="alert alert-warning">Router tidak terhubung.</div>
    @else
      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <div class="card border-0 bg-light text-center p-3">
            <div class="text-muted small">RX (Download)</div>
            <div class="fs-4 fw-bold text-primary" id="rxDisplay">0 bps</div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-0 bg-light text-center p-3">
            <div class="text-muted small">TX (Upload)</div>
            <div class="fs-4 fw-bold text-success" id="txDisplay">0 bps</div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-0 bg-light text-center p-3">
            <div class="text-muted small">Status</div>
            <div class="fs-6" id="statusDisplay">Berhenti</div>
          </div>
        </div>
      </div>
      <canvas id="trafficChart" height="80"></canvas>
    @endif
  </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const MAX_POINTS = 60;
let labels = [], rxData = [], txData = [], timer = null;
let currentIface = document.getElementById('ifaceSelect')?.value || 'ether1';

const ctx = document.getElementById('trafficChart')?.getContext('2d');
let chart = null;

if (ctx) {
    chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'RX (Download)',
                    data: rxData,
                    borderColor: 'rgb(13, 110, 253)',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 0,
                },
                {
                    label: 'TX (Upload)',
                    data: txData,
                    borderColor: 'rgb(25, 135, 84)',
                    backgroundColor: 'rgba(25, 135, 84, 0.1)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 0,
                }
            ]
        },
        options: {
            animation: false,
            responsive: true,
            interaction: { intersect: false, mode: 'index' },
            plugins: {
                legend: { position: 'top' },
                tooltip: {
                    callbacks: { label: ctx => ctx.dataset.label + ': ' + formatBps(ctx.raw) }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: v => formatBps(v) }
                },
                x: { ticks: { maxTicksLimit: 10 } }
            }
        }
    });
}

function formatBps(bps) {
    if (bps >= 1e9) return (bps / 1e9).toFixed(2) + ' Gbps';
    if (bps >= 1e6) return (bps / 1e6).toFixed(2) + ' Mbps';
    if (bps >= 1e3) return (bps / 1e3).toFixed(1) + ' Kbps';
    return bps + ' bps';
}

function fetchSample() {
    fetch('{{ route('traffic.sample') }}?interface=' + encodeURIComponent(currentIface))
        .then(r => r.json())
        .then(d => {
            const now = new Date().toLocaleTimeString('id-ID');
            if (labels.length >= MAX_POINTS) {
                labels.shift(); rxData.shift(); txData.shift();
            }
            labels.push(now);
            rxData.push(d.rx);
            txData.push(d.tx);
            chart?.update();
            document.getElementById('rxDisplay').textContent = formatBps(d.rx);
            document.getElementById('txDisplay').textContent = formatBps(d.tx);
        })
        .catch(() => {});
}

function toggleMonitor() {
    const btn = document.getElementById('toggleBtn');
    if (timer) {
        clearInterval(timer);
        timer = null;
        btn.className = 'btn btn-sm btn-success';
        btn.innerHTML = '<i class="bi bi-play-fill"></i> Mulai';
        document.getElementById('statusDisplay').textContent = 'Berhenti';
    } else {
        fetchSample();
        timer = setInterval(fetchSample, 2000);
        btn.className = 'btn btn-sm btn-danger';
        btn.innerHTML = '<i class="bi bi-stop-fill"></i> Stop';
        document.getElementById('statusDisplay').textContent = 'Memantau...';
    }
}

function changeIface() {
    currentIface = document.getElementById('ifaceSelect').value;
    labels = []; rxData = []; txData = [];
    if (chart) {
        chart.data.labels = labels;
        chart.data.datasets[0].data = rxData;
        chart.data.datasets[1].data = txData;
        chart.update();
    }
    document.getElementById('rxDisplay').textContent = '0 bps';
    document.getElementById('txDisplay').textContent = '0 bps';
}
</script>
@endpush
@endsection
