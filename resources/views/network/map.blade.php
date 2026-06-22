@extends('layouts.admin')
@section('title', 'Peta Jaringan')

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
#map { height: 560px; border-radius: .7rem; }
.node-badge { display:inline-block; padding:2px 7px; border-radius:50px; font-size:.72rem; font-weight:600; color:#fff; }
.nb-olt      { background:#c62828; }
.nb-odc      { background:#e65100; }
.nb-odp      { background:#2e7d32; }
.nb-tower    { background:#1565c0; }
.nb-customer { background:#6a1b9a; }
.nb-other    { background:#546e7a; }
</style>
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <div class="d-flex gap-2 flex-wrap">
    @foreach(['olt'=>'OLT','odc'=>'ODC','odp'=>'ODP','tower'=>'Tower','customer'=>'Customer'] as $t => $label)
      <span class="node-badge nb-{{ $t }}">{{ $label }}</span>
    @endforeach
  </div>
  <a href="{{ route('network.create') }}" class="btn btn-primary btn-sm">
    <i class="bi bi-plus-lg"></i> Tambah Node
  </a>
</div>

@if(session('ok'))
  <div class="alert alert-success alert-dismissible py-2"><button type="button" class="btn-close" data-bs-dismiss="alert"></button>{{ session('ok') }}</div>
@endif

<div class="row g-3">
  {{-- Map --}}
  <div class="col-lg-9">
    <div class="card sn-card p-2">
      <div id="map"></div>
      <div class="small text-muted mt-2 px-1">
        <i class="bi bi-info-circle"></i> Klik kanan pada peta untuk menambah node di lokasi tersebut. Klik marker untuk detail.
      </div>
    </div>
  </div>

  {{-- Node list sidebar --}}
  <div class="col-lg-3">
    <div class="card sn-card" style="max-height:620px; overflow-y:auto">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Node (<span id="nodeCount">0</span>)</h6>
      </div>
      <div id="nodeList" class="list-group list-group-flush small"></div>
    </div>
  </div>
</div>

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const COLORS = {
  olt:'#c62828', odc:'#e65100', odp:'#2e7d32',
  tower:'#1565c0', customer:'#6a1b9a', other:'#546e7a'
};

// Escape user-supplied node fields before building HTML (prevents stored XSS).
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

function makeIcon(type) {
  return L.divIcon({
    className: '',
    html: `<div style="width:14px;height:14px;border-radius:50%;background:${COLORS[type]||'#546e7a'};
                border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.4)"></div>`,
    iconSize: [14, 14],
    iconAnchor: [7, 7],
    popupAnchor: [0, -10],
  });
}

// Default center — Indonesia
const map = L.map('map').setView([-2.5, 118.0], 5);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

// Right-click to add node at that location
map.on('contextmenu', function(e) {
  const { lat, lng } = e.latlng;
  window.location.href = `{{ route('network.create') }}?lat=${lat.toFixed(6)}&lng=${lng.toFixed(6)}`;
});

// Load nodes from JSON API
fetch('{{ route('network.nodes') }}')
  .then(r => r.json())
  .then(nodes => {
    document.getElementById('nodeCount').textContent = nodes.length;
    const list = document.getElementById('nodeList');

    nodes.forEach(n => {
      // List item
      const item = document.createElement('a');
      item.href = n.edit_url;
      item.className = 'list-group-item list-group-item-action py-2';
      item.innerHTML = `<span class="node-badge nb-${esc(n.type)} me-1">${esc(n.label)}</span>${esc(n.name)}
        ${n.parent ? `<div class="text-muted" style="font-size:.7rem">↳ ${esc(n.parent)}</div>` : ''}`;
      list.appendChild(item);

      // Map marker (only if coords exist)
      if (n.lat && n.lng) {
        const marker = L.marker([n.lat, n.lng], { icon: makeIcon(n.type) }).addTo(map);
        const popup = `
          <strong>${esc(n.name)}</strong><br>
          <span style="color:${COLORS[n.type] || '#546e7a'}">${esc(n.label)}</span>
          ${n.parent ? ` <span class="text-muted">← ${esc(n.parent)}</span>` : ''}<br>
          ${n.address ? `<em>${esc(n.address)}</em><br>` : ''}
          ${n.notes   ? `<small>${esc(n.notes)}</small><br>` : ''}
          <a href="${esc(n.edit_url)}" class="btn btn-sm btn-outline-primary mt-1" style="font-size:.75rem">Edit</a>
        `;
        marker.bindPopup(popup);
      }
    });

    // Fit map to markers if any have coords
    const pts = nodes.filter(n => n.lat && n.lng).map(n => [n.lat, n.lng]);
    if (pts.length) map.fitBounds(pts, { padding: [40, 40] });
  });
</script>
@endpush
@endsection
