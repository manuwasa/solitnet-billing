@extends('layouts.admin')
@section('title', 'Laporan Penjualan')

@php
$months = [1=>'jan','feb','mar','apr','may','jun','jul','aug','sep','oct','nov','dec'];
$monthsFull = [1=>'January','February','March','April','May','June','July','August','September','October','November','December'];
$selDay   = $idhr !== '' ? explode('/', $idhr)[1] : '';
$selMonth = $idhr !== '' ? explode('/', $idhr)[0] : ($idbl !== '' ? substr($idbl,0,3) : $months[date('n')]);
$selYear  = $idhr !== '' ? explode('/', $idhr)[2] : ($idbl !== '' ? substr($idbl,3) : date('Y'));
$totalFmt = 'Rp ' . number_format($total, 0, ',', '.');
@endphp

@section('content')
@include('partials.status')

<div class="card sn-card mb-3">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0"><i class="bi bi-cash-stack"></i> Laporan Penjualan — {{ $label }}</h5>
    <div class="d-flex gap-2 flex-wrap">
      <a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.selling.export', ['idhr' => $idhr, 'idbl' => $idbl, 'prefix' => $prefix]) }}">
        <i class="bi bi-download"></i> Export CSV
      </a>
      @if($idbl !== '')
        <a class="btn btn-sm btn-outline-primary" href="{{ route('reports.resume', ['idbl' => $idbl]) }}">
          <i class="bi bi-bar-chart-line"></i> Resume Chart
        </a>
      @else
        @php
          $nowOwner = strtolower(date('M')) . date('Y');
          $idbl2 = $nowOwner;
          if ($idhr !== '') {
              $p = explode('/', $idhr);
              $idbl2 = ($p[0] ?? strtolower(date('M'))) . ($p[2] ?? date('Y'));
          }
        @endphp
        <a class="btn btn-sm btn-outline-info" href="{{ route('reports.selling', ['idbl' => $idbl2]) }}">
          <i class="bi bi-search"></i> {{ ucfirst(substr($idbl2,0,3)) . ' ' . substr($idbl2,3) }}
        </a>
      @endif
      <a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.selling') }}">
        <i class="bi bi-list"></i> Semua
      </a>
      @if($idbl !== '' || $idhr !== '')
        <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal">
          <i class="bi bi-trash"></i> Hapus Data
        </button>
      @endif
    </div>
  </div>

  <div class="card-body pb-2">
    {{-- Filter bar --}}
    <div class="row g-2 mb-3">
      <div class="col-auto">
        <select class="form-select form-select-sm" id="selD">
          <option value="">Hari</option>
          @for($x = 1; $x <= 31; $x++)
            @php $dd = str_pad($x,2,'0',STR_PAD_LEFT); @endphp
            <option value="{{ $dd }}" @selected($selDay == $dd)>{{ $dd }}</option>
          @endfor
        </select>
      </div>
      <div class="col-auto">
        <select class="form-select form-select-sm" id="selM">
          @foreach($months as $n => $m)
            <option value="{{ $m }}" @selected($selMonth == $m)>{{ $monthsFull[$n] }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-auto">
        <select class="form-select form-select-sm" id="selY">
          @for($y = date('Y'); $y >= 2018; $y--)
            <option value="{{ $y }}" @selected($selYear == $y)>{{ $y }}</option>
          @endfor
        </select>
      </div>
      <div class="col-auto">
        <input type="text" class="form-control form-control-sm" id="prefixInput"
               placeholder="Prefix..." value="{{ $prefix }}" style="width:120px">
      </div>
      <div class="col-auto">
        <button class="btn btn-sm btn-primary" onclick="applyFilter()">
          <i class="bi bi-search"></i> Filter
        </button>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table table-hover table-sm align-middle mb-0" id="sellingTable">
        <thead class="table-light">
          <tr>
            <th>#</th>
            <th>Tanggal</th>
            <th>Waktu</th>
            <th>Username</th>
            <th>Profile</th>
            <th>Keterangan</th>
            <th class="text-end">Harga</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($records as $i => $r)
            <tr>
              <td class="text-muted small">{{ $i + 1 }}</td>
              <td>{{ $r['date'] }}</td>
              <td>{{ $r['time'] }}</td>
              <td class="fw-semibold">{{ $r['user'] }}</td>
              <td>{{ $r['profile'] }}</td>
              <td>{{ $r['comment'] }}</td>
              <td class="text-end">{{ number_format($r['price'], 0, ',', '.') }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center text-muted py-4">
                {{ $connected ? 'Tidak ada data.' : 'Router tidak terhubung.' }}
              </td>
            </tr>
          @endforelse
        </tbody>
        @if(count($records) > 0)
        <tfoot class="table-light fw-bold">
          <tr>
            <td colspan="6" class="text-end">Total ({{ count($records) }} transaksi):</td>
            <td class="text-end">{{ $totalFmt }}</td>
          </tr>
        </tfoot>
        @endif
      </table>
    </div>
  </div>
</div>

{{-- Delete Modal --}}
<div class="modal fade" id="deleteModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h6 class="modal-title">Hapus Data Laporan</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body small">
        Yakin hapus semua data laporan <strong>{{ $label }}</strong>?
      </div>
      <div class="modal-footer">
        <form method="POST" action="{{ route('reports.destroy') }}">
          @csrf @method('DELETE')
          <input type="hidden" name="idhr" value="{{ $idhr }}">
          <input type="hidden" name="idbl" value="{{ $idbl }}">
          <button class="btn btn-danger btn-sm">Ya, Hapus</button>
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
        </form>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
function applyFilter() {
    const d = document.getElementById('selD').value;
    const m = document.getElementById('selM').value;
    const y = document.getElementById('selY').value;
    const p = document.getElementById('prefixInput').value;
    let url = '{{ route('reports.selling') }}';
    if (d !== '') {
        url += '?idhr=' + m + '/' + d + '/' + y;
    } else {
        url += '?idbl=' + m + y;
    }
    if (p) url += '&prefix=' + encodeURIComponent(p);
    window.location = url;
}

function exportTableToCSV(filename) {
    const rows = document.querySelectorAll('#sellingTable tr');
    const csv = [...rows].map(r =>
        [...r.querySelectorAll('td,th')].map(c => '"' + c.innerText.replace(/"/g,'""') + '"').join(',')
    ).join('\n');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], {type:'text/csv'}));
    a.download = filename;
    a.click();
}
</script>
@endpush
@endsection
