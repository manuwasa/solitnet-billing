@extends('layouts.admin')
@section('title', isset($node) ? 'Edit Node: ' . $node->name : 'Tambah Node Jaringan')

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>#pick-map { height:300px; border-radius:.5rem; }</style>
@endpush

@section('content')
<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card sn-card">
      <div class="card-header">
        <h5 class="mb-0">{{ isset($node) ? 'Edit Node: ' . $node->name : 'Tambah Node Baru' }}</h5>
      </div>
      <div class="card-body">
        @if($errors->any())
          <div class="alert alert-danger small">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
          </div>
        @endif

        <form method="POST"
              action="{{ isset($node) ? route('network.update', $node) : route('network.store') }}">
          @csrf
          @if(isset($node)) @method('PUT') @endif

          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label fw-semibold">Nama Node <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control"
                     value="{{ old('name', $node->name ?? '') }}" required>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Tipe <span class="text-danger">*</span></label>
              <select name="type" class="form-select">
                @foreach(['olt'=>'OLT','odc'=>'ODC','odp'=>'ODP','tower'=>'Tower','customer'=>'Customer','other'=>'Other'] as $val=>$lbl)
                  <option value="{{ $val }}" @selected(old('type', $node->type ?? 'odp') === $val)>{{ $lbl }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-semibold">Latitude</label>
              <input type="text" name="lat" id="lat" class="form-control font-monospace"
                     value="{{ old('lat', $node->lat ?? $lat ?? '') }}" placeholder="-7.250445">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Longitude</label>
              <input type="text" name="lng" id="lng" class="form-control font-monospace"
                     value="{{ old('lng', $node->lng ?? $lng ?? '') }}" placeholder="112.768845">
            </div>

            {{-- Mini map picker --}}
            <div class="col-12">
              <label class="form-label fw-semibold small">Klik peta untuk mengisi koordinat</label>
              <div id="pick-map"></div>
            </div>

            <div class="col-12">
              <label class="form-label fw-semibold">Alamat / Lokasi</label>
              <input type="text" name="address" class="form-control"
                     value="{{ old('address', $node->address ?? '') }}"
                     placeholder="Jl. Merdeka No.1, Surabaya">
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Parent Node (terhubung ke)</label>
              <select name="parent_id" class="form-select">
                <option value="">— Tidak ada (root) —</option>
                @foreach($parents as $p)
                  <option value="{{ $p->id }}" @selected(old('parent_id', $node->parent_id ?? '') == $p->id)>
                    [{{ strtoupper($p->type) }}] {{ $p->name }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Router Session (ID)</label>
              <input type="text" name="router_session" class="form-control"
                     value="{{ old('router_session', $node->router_session ?? '') }}"
                     placeholder="Opsional — ID numerik Router">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Username PPPoE</label>
              <input type="text" name="ppp_username" class="form-control"
                     value="{{ old('ppp_username', $node->ppp_username ?? '') }}">
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Catatan</label>
              <textarea name="notes" class="form-control" rows="2">{{ old('notes', $node->notes ?? '') }}</textarea>
            </div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive"
                       @checked(old('is_active', $node->is_active ?? true))>
                <label class="form-check-label" for="isActive">Node Aktif</label>
              </div>
            </div>
          </div>

          <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-save"></i> {{ isset($node) ? 'Update' : 'Simpan' }}
            </button>
            <a href="{{ route('network.map') }}" class="btn btn-outline-secondary">Batal</a>
            @isset($node)
              {{-- Tombol terhubung ke #nodeDeleteForm (di luar form utama) — JANGAN sarangkan form di sini --}}
              <button type="submit" form="nodeDeleteForm" class="btn btn-outline-danger ms-auto">
                <i class="bi bi-trash"></i> Hapus
              </button>
            @endisset
          </div>
        </form>

        @isset($node)
        {{-- Form hapus node — HARUS di luar form utama (nested form = HTML tidak valid:
             menutup form utama lebih awal & menyuntik _method=DELETE yang membuat tombol
             Update justru menghapus node). --}}
        <form method="POST" action="{{ route('network.destroy', $node) }}" id="nodeDeleteForm" class="d-none"
              onsubmit="return confirm('Hapus node ini?')">
          @csrf @method('DELETE')
        </form>
        @endisset
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const latInput = document.getElementById('lat');
const lngInput = document.getElementById('lng');
const initLat  = parseFloat(latInput.value) || -2.5;
const initLng  = parseFloat(lngInput.value) || 118.0;
const initZoom = (latInput.value && lngInput.value) ? 14 : 5;

const map = L.map('pick-map').setView([initLat, initLng], initZoom);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
  { attribution: '&copy; OpenStreetMap contributors' }).addTo(map);

let marker = null;
if (latInput.value && lngInput.value) {
  marker = L.marker([initLat, initLng]).addTo(map);
}

map.on('click', function(e) {
  const { lat, lng } = e.latlng;
  latInput.value = lat.toFixed(6);
  lngInput.value = lng.toFixed(6);
  if (marker) marker.setLatLng(e.latlng);
  else marker = L.marker(e.latlng).addTo(map);
});
</script>
@endpush
@endsection
