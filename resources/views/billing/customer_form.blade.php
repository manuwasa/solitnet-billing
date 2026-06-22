@extends('layouts.admin')
@section('title', 'Data Billing — ' . $username)

@section('content')
@include('partials.status')

<div class="card sn-card">
  <div class="card-header">
    <h5 class="mb-0"><i class="bi bi-person-gear"></i> Data Billing: {{ $username }}</h5>
    <div class="text-muted small">Router: {{ $router->name }}</div>
  </div>
  <div class="card-body">
    <form method="POST" action="{{ route('billing.customers.upsert') }}">
      @csrf
      <input type="hidden" name="router_id" value="{{ $router->id }}">
      <input type="hidden" name="ppp_username" value="{{ $username }}">

      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">No. HP (WhatsApp) <span class="text-danger">*</span></label>
          <input type="text" name="phone" class="form-control"
                 value="{{ old('phone', $customer->phone ?? '') }}"
                 placeholder="6281234567890">
          <div class="form-text">Format: 62xxx (tanpa + atau 0)</div>
        </div>
        <div class="col-md-3">
          <label class="form-label">Tagihan / Bulan (Rp)</label>
          <input type="number" name="amount" class="form-control"
                 value="{{ old('amount', $customer->amount ?? 0) }}" min="0" step="1000">
        </div>
        <div class="col-md-2">
          <label class="form-label">Profile Aktif</label>
          <select name="active_profile" class="form-select">
            <option value="">— pilih —</option>
            @foreach($profiles as $p)
              <option value="{{ $p['name'] }}" @selected(($customer->active_profile??'')===$p['name'])>{{ $p['name'] }}</option>
            @endforeach
            {{-- Allow manual if router disconnected --}}
            @if(empty($profiles) && !empty($customer->active_profile))
              <option value="{{ $customer->active_profile }}" selected>{{ $customer->active_profile }}</option>
            @endif
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Profile Isolir</label>
          <select name="isolir_profile" class="form-select">
            <option value="">— default dari pengaturan —</option>
            @foreach($profiles as $p)
              <option value="{{ $p['name'] }}" @selected(($customer->isolir_profile??'')===$p['name'])>{{ $p['name'] }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="mt-3 d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
        <a href="{{ route('billing.customers') }}" class="btn btn-light">Batal</a>
      </div>
    </form>
  </div>
</div>

{{-- Quick actions --}}
@if($customer->exists)
<div class="card sn-card mt-3">
  <div class="card-header"><h6 class="mb-0">Aksi Cepat</h6></div>
  <div class="card-body d-flex gap-2 flex-wrap">
    <form method="POST" action="{{ route('billing.activate') }}">
      @csrf
      <input type="hidden" name="router_id" value="{{ $router->id }}">
      <input type="hidden" name="username" value="{{ $username }}">
      <button class="btn btn-success btn-sm" onclick="return confirm('Aktifkan {{ $username }}?')">
        <i class="bi bi-play-circle"></i> Aktifkan
      </button>
    </form>
    <form method="POST" action="{{ route('billing.isolir') }}">
      @csrf
      <input type="hidden" name="router_id" value="{{ $router->id }}">
      <input type="hidden" name="username" value="{{ $username }}">
      <button class="btn btn-warning btn-sm" onclick="return confirm('Isolir {{ $username }}?')">
        <i class="bi bi-pause-circle"></i> Isolir
      </button>
    </form>
    <form method="POST" action="{{ route('billing.send-link') }}">
      @csrf
      <input type="hidden" name="router_id" value="{{ $router->id }}">
      <input type="hidden" name="username" value="{{ $username }}">
      <button class="btn btn-info btn-sm" onclick="return confirm('Kirim link WA ke {{ $username }}?')">
        <i class="bi bi-whatsapp"></i> Kirim Link WA
      </button>
    </form>
  </div>
</div>
@endif
@endsection
