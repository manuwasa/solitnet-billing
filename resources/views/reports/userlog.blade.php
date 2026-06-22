@extends('layouts.admin')
@section('title', 'User Log')

@php
$months = [1=>'jan','feb','mar','apr','may','jun','jul','aug','sep','oct','nov','dec'];
$monthsFull = [1=>'January','February','March','April','May','June','July','August','September','October','November','December'];
$selDay   = $idhr !== '' ? explode('/', $idhr)[1] : '';
$selMonth = $idhr !== '' ? explode('/', $idhr)[0] : ($idbl !== '' ? substr($idbl,0,3) : $months[date('n')]);
$selYear  = $idhr !== '' ? explode('/', $idhr)[2] : ($idbl !== '' ? substr($idbl,3) : date('Y'));
@endphp

@section('content')
@include('partials.status')

<div class="card sn-card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0"><i class="bi bi-journal-text"></i> User Log — {{ $label }}</h5>
    <div class="d-flex gap-2">
      <button class="btn btn-sm btn-outline-secondary" onclick="exportTableToCSV('userlog-{{ $idhr ?: ($idbl ?: 'semua') }}.csv')">
        <i class="bi bi-download"></i> CSV
      </button>
      <a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.userlog') }}">
        <i class="bi bi-list"></i> Semua
      </a>
    </div>
  </div>

  <div class="card-body pb-2">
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
        <button class="btn btn-sm btn-primary" onclick="applyFilter()">
          <i class="bi bi-search"></i> Filter
        </button>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table table-hover table-sm align-middle mb-0" id="logTable">
        <thead class="table-light">
          <tr>
            <th>#</th>
            <th>Tanggal</th>
            <th>Waktu</th>
            <th>Username</th>
            <th>IP Address</th>
            <th>MAC Address</th>
            <th>Validity</th>
          </tr>
        </thead>
        <tbody>
          @forelse($records as $i => $r)
            <tr>
              <td class="text-muted small">{{ $i + 1 }}</td>
              <td>{{ $r['date'] }}</td>
              <td>{{ $r['time'] }}</td>
              <td class="fw-semibold">{{ $r['user'] }}</td>
              <td><code>{{ $r['address'] }}</code></td>
              <td><code>{{ $r['mac'] }}</code></td>
              <td>{{ $r['validity'] }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center text-muted py-4">
                {{ $connected ? 'Tidak ada data.' : 'Router tidak terhubung.' }}
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

@push('scripts')
<script>
function applyFilter() {
    const d = document.getElementById('selD').value;
    const m = document.getElementById('selM').value;
    const y = document.getElementById('selY').value;
    let url = '{{ route('reports.userlog') }}';
    if (d !== '') {
        url += '?idhr=' + m + '/' + d + '/' + y;
    } else {
        url += '?idbl=' + m + y;
    }
    window.location = url;
}

function exportTableToCSV(filename) {
    const rows = document.querySelectorAll('#logTable tr');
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
