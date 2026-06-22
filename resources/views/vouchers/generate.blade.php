@extends('layouts.admin')
@section('title', 'Generate Voucher Hotspot')

@section('content')
@include('partials.status')

<div class="row g-3">
{{-- Generator form --}}
<div class="col-lg-7">
<div class="card sn-card">
  <div class="card-header">
    <h5 class="mb-0"><i class="bi bi-ticket-perforated"></i> Generate Voucher Hotspot</h5>
  </div>
  <div class="card-body">
    <form method="POST" action="{{ route('vouchers.store') }}" id="genForm">
      @csrf
      <div class="row g-3">

        <div class="col-md-4">
          <label class="form-label">Jumlah <span class="text-danger">*</span></label>
          <input type="number" name="qty" id="f_qty" class="form-control" value="{{ old('qty', 1) }}" min="1" max="500" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Server</label>
          <select name="server" id="f_server" class="form-select">
            <option value="all">all</option>
            @foreach($servers as $srv)
              <option value="{{ $srv['name'] }}">{{ $srv['name'] }}</option>
            @endforeach
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label">Mode User</label>
          <select name="user" id="userMode" class="form-select" onchange="updateChars()">
            <option value="up">User + Password (up)</option>
            <option value="vc">Voucher Code (vc)</option>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label">Panjang Kode</label>
          <select name="userl" id="userl" class="form-select">
            @foreach([3,4,5,6,7,8] as $l)
              <option value="{{ $l }}" @selected(old('userl',4)==$l)>{{ $l }}</option>
            @endforeach
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label">Prefix</label>
          <input type="text" name="prefix" id="f_prefix" class="form-control" maxlength="6"
                 value="{{ old('prefix') }}" placeholder="mis. SN-">
        </div>

        <div class="col-md-4">
          <label class="form-label">Karakter</label>
          <select name="char" id="f_char" class="form-select">
            <option value="lower">Random abcd</option>
            <option value="upper">Random ABCD</option>
            <option value="upplow">Random aBcD</option>
            <option value="mix">Random 5ab2c34d</option>
            <option value="mix1">Random 5AB2C34D</option>
            <option value="mix2">Random 5aB2c34D</option>
            <option value="num">Random 1234</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Profile <span class="text-danger">*</span></label>
          <select name="profile" id="profileSel" class="form-select" required onchange="loadProfileMeta()">
            @if($genprof !== '')
              <option value="{{ $genprof }}" selected>{{ $genprof }}</option>
            @endif
            @foreach($profiles as $p)
              @if($p['name'] !== $genprof)
                <option value="{{ $p['name'] }}">{{ $p['name'] }}</option>
              @endif
            @endforeach
          </select>
        </div>

        <div class="col-md-6 d-flex align-items-end" id="profileMetaWrap">
          @if($profileMeta)
            <div class="alert alert-light border mb-0 w-100 small">
              <strong>Validity:</strong> {{ $profileMeta['validity'] ?: '-' }} |
              <strong>Harga:</strong> Rp {{ number_format($profileMeta['price'],0,',','.') }} |
              <strong>Lock:</strong> {{ $profileMeta['lock'] }}
            </div>
          @endif
        </div>

        <div class="col-md-4">
          <label class="form-label">Time Limit</label>
          <input type="text" name="timelimit" id="f_timelimit" class="form-control"
                 value="{{ old('timelimit') }}" placeholder="mis. 1h">
          <div class="form-text">Kosong = tidak terbatas</div>
        </div>

        <div class="col-md-4">
          <label class="form-label">Data Limit</label>
          <div class="input-group">
            <input type="number" name="datalimit" id="f_datalimit" class="form-control"
                   min="0" value="{{ old('datalimit', 0) }}">
            <select name="mbgb" id="f_mbgb" class="form-select" style="max-width:80px">
              <option value="1048576">MB</option>
              <option value="1073741824">GB</option>
            </select>
          </div>
          <div class="form-text">0 = tidak terbatas</div>
        </div>

        <div class="col-md-4">
          <label class="form-label">Keterangan Tambahan</label>
          <input type="text" name="adcomment" id="f_adcomment" class="form-control"
                 value="{{ old('adcomment') }}" placeholder="opsional">
        </div>

      </div>

      <div class="mt-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary" @disabled(!$connected)>
          <i class="bi bi-plus-circle"></i> Generate
        </button>
        <button type="button" class="btn btn-outline-success" onclick="savePreset()" @disabled(!$connected)>
          <i class="bi bi-bookmark-plus"></i> Simpan sbg Quick Print
        </button>
        <a href="{{ route('hotspot.users.index') }}" class="btn btn-light">
          <i class="bi bi-people"></i> User List
        </a>
      </div>
    </form>
  </div>
</div>

{{-- Quick Print presets --}}
<div class="card sn-card mt-3">
  <div class="card-header"><h6 class="mb-0"><i class="bi bi-lightning-charge"></i> Quick Print</h6></div>
  <div class="card-body">
    @forelse($presets as $preset)
      <div class="d-flex align-items-center justify-content-between border rounded p-2 mb-2">
        <div>
          <span class="fw-semibold">{{ $preset->name }}</span>
          <span class="small text-muted">— {{ $preset->qty }}x {{ $preset->profile }}
            ({{ $preset->user_mode }}, {{ $preset->char_type }}, panjang {{ $preset->userl }})</span>
        </div>
        <div class="d-flex gap-1">
          <button type="button" class="btn btn-sm btn-success"
                  onclick='applyPreset(@json($preset))' @disabled(!$connected)>
            <i class="bi bi-lightning"></i> Pakai
          </button>
          <form method="POST" action="{{ route('vouchers.presets.delete', $preset) }}"
                onsubmit="return confirm('Hapus Quick Print {{ $preset->name }}?')">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
          </form>
        </div>
      </div>
    @empty
      <p class="text-muted small mb-0">Belum ada preset. Isi form lalu klik "Simpan sbg Quick Print".</p>
    @endforelse
  </div>
</div>
</div>

{{-- Last generated info --}}
<div class="col-lg-5">
<div class="card sn-card">
  <div class="card-header">
    <h5 class="mb-0"><i class="bi bi-clock-history"></i> Generate Terakhir</h5>
  </div>
  <div class="card-body">
    @if($lastGen)
      <table class="table table-sm mb-3">
        <tr><th>Kode</th><td>{{ $lastGen['code'] }}</td></tr>
        <tr><th>Tanggal</th><td>{{ $lastGen['date'] }}</td></tr>
        <tr><th>Profile</th><td>{{ $lastGen['profile'] }}</td></tr>
        <tr><th>Validity</th><td>{{ $lastGen['validity'] ?: '-' }}</td></tr>
        <tr><th>Time Limit</th><td>{{ $lastGen['timelimit'] }}</td></tr>
        <tr><th>Data Limit</th><td>{{ $lastGen['datalimit'] }}</td></tr>
        <tr><th>Harga</th><td>Rp {{ number_format($lastGen['price'],0,',','.') }}</td></tr>
        <tr><th>H. Jual</th><td>Rp {{ number_format($lastGen['sprice'],0,',','.') }}</td></tr>
        <tr><th>Lock User</th><td>{{ $lastGen['lock'] }}</td></tr>
        <tr><th>Jumlah</th><td>{{ $lastGen['qty'] }} voucher</td></tr>
      </table>
      <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('vouchers.print', ['commt' => $lastGen['commt']]) }}" target="_blank">
          <i class="bi bi-printer"></i> Print Default
        </a>
        <a class="btn btn-sm btn-outline-info" href="{{ route('vouchers.print', ['commt' => $lastGen['commt'], 'small' => 1]) }}" target="_blank">
          <i class="bi bi-file-text"></i> Print Small
        </a>
        <a class="btn btn-sm btn-outline-warning" href="{{ route('vouchers.print', ['commt' => $lastGen['commt'], 'thermal' => 1]) }}" target="_blank">
          <i class="bi bi-receipt"></i> Thermal
        </a>
      </div>
    @else
      <p class="text-muted small">Belum ada generate.</p>
    @endif
  </div>
</div>
</div>
</div>

{{-- Hidden form to save a preset (reuses current field values) --}}
<form method="POST" action="{{ route('vouchers.presets.save') }}" id="savePresetForm" class="d-none">
  @csrf
  <input type="hidden" name="name"      id="sp_name">
  <input type="hidden" name="server"    id="sp_server">
  <input type="hidden" name="profile"   id="sp_profile">
  <input type="hidden" name="qty"       id="sp_qty">
  <input type="hidden" name="user"      id="sp_user">
  <input type="hidden" name="userl"     id="sp_userl">
  <input type="hidden" name="prefix"    id="sp_prefix">
  <input type="hidden" name="char"      id="sp_char">
  <input type="hidden" name="timelimit" id="sp_timelimit">
  <input type="hidden" name="datalimit" id="sp_datalimit">
  <input type="hidden" name="mbgb"      id="sp_mbgb">
  <input type="hidden" name="adcomment" id="sp_adcomment">
</form>

@push('scripts')
<script>
function val(id){ return document.getElementById(id).value; }

function savePreset() {
    var name = prompt('Nama Quick Print (mis. "Voucher 1 Jam"):');
    if (!name) return;
    document.getElementById('sp_name').value      = name;
    document.getElementById('sp_server').value    = val('f_server');
    document.getElementById('sp_profile').value   = val('profileSel');
    document.getElementById('sp_qty').value       = val('f_qty');
    document.getElementById('sp_user').value      = val('userMode');
    document.getElementById('sp_userl').value     = val('userl');
    document.getElementById('sp_prefix').value    = val('f_prefix');
    document.getElementById('sp_char').value      = val('f_char');
    document.getElementById('sp_timelimit').value = val('f_timelimit');
    document.getElementById('sp_datalimit').value = val('f_datalimit');
    document.getElementById('sp_mbgb').value      = val('f_mbgb');
    document.getElementById('sp_adcomment').value = val('f_adcomment');
    document.getElementById('savePresetForm').submit();
}

function applyPreset(p) {
    document.getElementById('f_qty').value       = p.qty;
    document.getElementById('f_server').value    = p.server;
    document.getElementById('userMode').value    = p.user_mode;
    document.getElementById('userl').value       = p.userl;
    document.getElementById('f_prefix').value    = p.prefix || '';
    document.getElementById('f_char').value      = p.char_type;
    document.getElementById('profileSel').value  = p.profile;
    document.getElementById('f_timelimit').value = p.timelimit || '';
    document.getElementById('f_datalimit').value = p.datalimit || 0;
    document.getElementById('f_mbgb').value      = p.mbgb;
    document.getElementById('f_adcomment').value = p.comment || '';
    // langsung generate
    document.getElementById('genForm').submit();
}

function loadProfileMeta() {
    const prof = document.getElementById('profileSel').value;
    const wrap = document.getElementById('profileMetaWrap');
    wrap.innerHTML = '<div class="text-muted small py-2">Memuat...</div>';
    fetch('{{ route('vouchers.index') }}?genprof=' + encodeURIComponent(prof))
        .then(r => r.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const meta = doc.getElementById('profileMetaWrap');
            if (meta) wrap.innerHTML = meta.innerHTML;
        });
}
</script>
@endpush
@endsection
