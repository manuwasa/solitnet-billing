@extends('layouts.admin')
@section('title', 'Link Pelanggan')

@section('content')
@include('partials.status')

<div class="mb-3">
  <p class="text-muted mb-1">Bagikan link ini ke pelanggan Anda. Slug ISP Anda:
    <span class="badge bg-primary">{{ $slug }}</span></p>
  <p class="text-muted small mb-0">Ingin ubah slug? Hubungi admin SolitNet (diatur di panel platform).</p>
</div>

<div class="row g-3">
  @foreach($links as $i => $lnk)
  <div class="col-lg-4">
    <div class="card sn-card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center gap-2 mb-2">
          <i class="bi {{ $lnk['icon'] }} fs-4 text-primary"></i>
          <div>
            <div class="fw-semibold">{{ $lnk['label'] }}</div>
            <div class="small text-muted">{{ $lnk['desc'] }}</div>
          </div>
        </div>

        <div class="input-group input-group-sm mb-2">
          <input type="text" class="form-control" id="lnk{{ $i }}" value="{{ $lnk['url'] }}" readonly>
          <button class="btn btn-outline-primary" type="button" onclick="salin('lnk{{ $i }}', this)">
            <i class="bi bi-clipboard"></i> Salin
          </button>
        </div>

        <div class="text-center">
          <div id="qr{{ $i }}" class="d-inline-block p-2 bg-white rounded border" data-url="{{ $lnk['url'] }}"></div>
          <div class="small text-muted mt-1">QR untuk ditempel / dibagikan</div>
        </div>
      </div>
    </div>
  </div>
  @endforeach
</div>

<div class="alert alert-light border mt-3 small">
  <i class="bi bi-info-circle"></i> Link sudah berisi slug ISP Anda (<code>?t={{ $slug }}</code>),
  jadi data yang muncul ke pelanggan dijamin milik ISP Anda saja.
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/gh/davidshimjs/qrcodejs@gh-pages/qrcode.min.js"></script>
<script>
function salin(id, btn) {
  var el = document.getElementById(id);
  el.select(); el.setSelectionRange(0, 99999);
  navigator.clipboard.writeText(el.value).then(function () {
    var html = btn.innerHTML; btn.innerHTML = '<i class="bi bi-check-lg"></i> Tersalin';
    setTimeout(function(){ btn.innerHTML = html; }, 1500);
  });
}
// Render QR codes (client-side; no data leaves the browser)
document.querySelectorAll('[id^=qr]').forEach(function (box) {
  if (window.QRCode) { new QRCode(box, { text: box.dataset.url, width: 128, height: 128 }); }
});
</script>
@endpush
