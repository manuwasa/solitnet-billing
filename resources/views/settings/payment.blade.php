@extends('layouts.admin')
@section('title', 'Pengaturan Pembayaran')

@section('content')
@include('partials.status')

<form method="POST" action="{{ route('settings.payment.update') }}">
@csrf @method('PUT')

{{-- Info ISP --}}
<div class="card sn-card mb-3">
  <div class="card-header"><h5 class="mb-0"><i class="bi bi-building"></i> Informasi ISP</h5></div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Nama ISP / Perusahaan</label>
        <input type="text" name="settings[company_name]" class="form-control"
               value="{{ $settings['company_name'] ?? '' }}" placeholder="SolitNet">
      </div>
      <div class="col-md-6">
        <label class="form-label">Nomor Telepon / WA Bisnis</label>
        <input type="text" name="settings[company_phone]" class="form-control"
               value="{{ $settings['company_phone'] ?? '' }}" placeholder="6281234567890">
      </div>
      <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" name="settings[company_email]" class="form-control"
               value="{{ $settings['company_email'] ?? '' }}" placeholder="info@solitnet.id">
      </div>
      <div class="col-md-6">
        <label class="form-label">Alamat</label>
        <input type="text" name="settings[company_address]" class="form-control"
               value="{{ $settings['company_address'] ?? '' }}" placeholder="Jl. Contoh No.1">
      </div>
    </div>
  </div>
</div>

{{-- Logo (form terpisah karena multipart upload) --}}
<div class="card sn-card mb-3">
  <div class="card-header"><h5 class="mb-0"><i class="bi bi-image"></i> Logo (untuk voucher &amp; struk)</h5></div>
  <div class="card-body">
    <div class="row align-items-center g-3">
      <div class="col-auto">
        @if(!empty($settings['company_logo']) && file_exists(public_path($settings['company_logo'])))
          <img src="{{ asset($settings['company_logo']) }}" alt="Logo" style="max-height:64px;max-width:200px;border:1px solid #eee;padding:4px;border-radius:6px">
        @else
          <div class="text-muted small"><i class="bi bi-image"></i> Belum ada logo</div>
        @endif
      </div>
      <div class="col">
        {{-- Input logo terhubung ke #logoUploadForm (didefinisikan di luar form utama) via atribut form="" --}}
        <div class="d-flex gap-2 align-items-center flex-wrap">
          <input type="file" name="logo" form="logoUploadForm" class="form-control form-control-sm" accept="image/*" style="max-width:300px" required>
          <button type="submit" form="logoUploadForm" class="btn btn-sm btn-primary"><i class="bi bi-upload"></i> Unggah Logo</button>
        </div>
        <div class="form-text">PNG/JPG, maks 1MB. Disarankan transparan (PNG).</div>
      </div>
    </div>
  </div>
</div>

{{-- Kustomisasi Voucher --}}
<div class="card sn-card mb-3">
  <div class="card-header"><h5 class="mb-0"><i class="bi bi-ticket-perforated"></i> Kustomisasi Voucher</h5></div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-5">
        <label class="form-label">Judul Voucher (header)</label>
        <input type="text" name="settings[voucher_title]" class="form-control"
               value="{{ $settings['voucher_title'] ?? '' }}" placeholder="Kosong = pakai Nama ISP">
      </div>
      <div class="col-md-5">
        <label class="form-label">Catatan Kaki Voucher (footer)</label>
        <input type="text" name="settings[voucher_footer]" class="form-control"
               value="{{ $settings['voucher_footer'] ?? '' }}" placeholder="cth: Hubungi 08xx jika bermasalah">
      </div>
      <div class="col-md-2">
        <label class="form-label">Mata Uang</label>
        <input type="text" name="settings[currency]" class="form-control"
               value="{{ $settings['currency'] ?? 'Rp' }}" placeholder="Rp">
      </div>
      <div class="col-12">
        <div class="form-check">
          <input type="hidden" name="settings[voucher_show_price]" value="0">
          <input class="form-check-input" type="checkbox" name="settings[voucher_show_price]" value="1"
                 @checked(($settings['voucher_show_price'] ?? '1') === '1') id="vShowPrice">
          <label class="form-check-label" for="vShowPrice">Tampilkan harga di voucher</label>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- Gateway --}}
<div class="card sn-card mb-3">
  <div class="card-header"><h5 class="mb-0"><i class="bi bi-credit-card"></i> Payment Gateway</h5></div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label">Gateway Default</label>
        <select name="settings[default_gateway]" class="form-select">
          @foreach(['midtrans','xendit','tripay'] as $gw)
            <option value="{{ $gw }}" @selected(($settings['default_gateway']??'midtrans')===$gw)>{{ ucfirst($gw) }}</option>
          @endforeach
        </select>
      </div>

      {{-- Midtrans --}}
      <div class="col-12"><hr class="my-1"><strong class="small text-muted">Midtrans</strong></div>
      <div class="col-md-6">
        <label class="form-label">Server Key</label>
        <input type="password" name="settings[midtrans_server_key]" class="form-control"
               value="{{ $settings['midtrans_server_key'] ?? '' }}" autocomplete="off">
      </div>
      <div class="col-md-4">
        <label class="form-label">Client Key</label>
        <input type="text" name="settings[midtrans_client_key]" class="form-control"
               value="{{ $settings['midtrans_client_key'] ?? '' }}">
      </div>
      <div class="col-md-2 d-flex align-items-end">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="settings[midtrans_is_production]" value="1"
                 @checked(($settings['midtrans_is_production']??'0')==='1') id="midProd">
          <label class="form-check-label" for="midProd">Production</label>
        </div>
      </div>

      {{-- Xendit --}}
      <div class="col-12"><hr class="my-1"><strong class="small text-muted">Xendit</strong></div>
      <div class="col-md-6">
        <label class="form-label">Secret Key</label>
        <input type="password" name="settings[xendit_secret_key]" class="form-control"
               value="{{ $settings['xendit_secret_key'] ?? '' }}" autocomplete="off">
      </div>
      <div class="col-md-6">
        <label class="form-label">Callback Token</label>
        <input type="password" name="settings[xendit_callback_token]" class="form-control"
               value="{{ $settings['xendit_callback_token'] ?? '' }}" autocomplete="off">
      </div>

      {{-- Tripay --}}
      <div class="col-12"><hr class="my-1"><strong class="small text-muted">Tripay</strong></div>
      <div class="col-md-4">
        <label class="form-label">API Key</label>
        <input type="password" name="settings[tripay_api_key]" class="form-control"
               value="{{ $settings['tripay_api_key'] ?? '' }}" autocomplete="off">
      </div>
      <div class="col-md-4">
        <label class="form-label">Private Key</label>
        <input type="password" name="settings[tripay_private_key]" class="form-control"
               value="{{ $settings['tripay_private_key'] ?? '' }}" autocomplete="off">
      </div>
      <div class="col-md-2">
        <label class="form-label">Merchant Code</label>
        <input type="text" name="settings[tripay_merchant_code]" class="form-control"
               value="{{ $settings['tripay_merchant_code'] ?? '' }}">
      </div>
      <div class="col-md-2 d-flex align-items-end">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="settings[tripay_is_production]" value="1"
                 @checked(($settings['tripay_is_production']??'0')==='1') id="triProd">
          <label class="form-check-label" for="triProd">Production</label>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- Manual bank transfer (no gateway needed) --}}
<div class="card sn-card mb-3">
  <div class="card-header"><h5 class="mb-0"><i class="bi bi-cash-coin"></i> Transfer Manual (tanpa gateway)</h5></div>
  <div class="card-body">
    <div class="form-check mb-2">
      <input type="hidden" name="settings[manual_transfer_enabled]" value="0">
      <input class="form-check-input" type="checkbox" name="settings[manual_transfer_enabled]" value="1"
             @checked(($settings['manual_transfer_enabled'] ?? '0') === '1') id="manualPay">
      <label class="form-check-label" for="manualPay">Aktifkan pembayaran transfer manual</label>
    </div>
    <label class="form-label">Info Rekening / Instruksi Transfer</label>
    <textarea name="settings[manual_transfer_info]" class="form-control" rows="3"
              placeholder="cth: Transfer ke BCA 1234567890 a.n. SolitNet. Konfirmasi ke WA 08xx setelah transfer.">{{ $settings['manual_transfer_info'] ?? '' }}</textarea>
    <div class="form-text">Ditampilkan ke pelanggan di halaman pembayaran. Cocok bila ISP tidak pakai payment gateway.
      Konfirmasi pembayaran dilakukan admin via tombol <strong>Konfirmasi Bayar</strong> di Data Pelanggan.</div>
  </div>
</div>

{{-- WhatsApp --}}
<div class="card sn-card mb-3">
  <div class="card-header"><h5 class="mb-0"><i class="bi bi-whatsapp"></i> WhatsApp (Wablas) — opsional</h5></div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Wablas Token</label>
        <input type="password" name="settings[wablas_token]" class="form-control"
               value="{{ $settings['wablas_token'] ?? '' }}" autocomplete="off">
      </div>
      <div class="col-md-6">
        <label class="form-label">Domain Wablas</label>
        <input type="text" name="settings[wablas_domain]" class="form-control"
               value="{{ $settings['wablas_domain'] ?? 'solo.wablas.com' }}">
      </div>
      <div class="col-md-12">
        <label class="form-label">Template Pesan Pengingat</label>
        <textarea name="settings[wa_message_template]" class="form-control" rows="4"
                  placeholder="Variabel: {name} {profile} {expiry_date} {currency} {amount} {payment_url}">{{ $settings['wa_message_template'] ?? '' }}</textarea>
      </div>
      <div class="col-md-12">
        <label class="form-label">Template Pesan Sukses Pembayaran</label>
        <textarea name="settings[wa_success_template]" class="form-control" rows="3"
                  placeholder="Variabel: {name} {username} {profile} {currency} {amount}">{{ $settings['wa_success_template'] ?? '' }}</textarea>
      </div>
    </div>
  </div>
</div>

{{-- Test WhatsApp (form terpisah, di luar form utama via closing tag trick tidak bisa — pakai JS submit ke route lain) --}}
<div class="card sn-card mb-3">
  <div class="card-body">
    <label class="form-label fw-semibold"><i class="bi bi-send"></i> Tes Kirim WhatsApp</label>
    <div class="input-group" style="max-width:480px">
      <input type="text" id="testPhone" class="form-control" placeholder="08xxxxxxxxxx (nomor Anda)">
      <button type="button" class="btn btn-success" onclick="submitTestWa()">
        <i class="bi bi-whatsapp"></i> Kirim Tes
      </button>
    </div>
    <div class="form-text">Simpan pengaturan dulu, lalu kirim tes untuk memverifikasi Wablas berfungsi.</div>
  </div>
</div>

{{-- System --}}
<div class="card sn-card mb-3">
  <div class="card-header"><h5 class="mb-0"><i class="bi bi-gear"></i> Sistem</h5></div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-3">
        <label class="form-label">Ingatkan H- (hari)</label>
        <input type="number" name="settings[notify_days_before]" class="form-control"
               value="{{ $settings['notify_days_before'] ?? 3 }}" min="0" max="30">
      </div>
      <div class="col-md-3">
        <label class="form-label">Profile Isolir</label>
        <input type="text" name="settings[isolir_profile]" class="form-control"
               value="{{ $settings['isolir_profile'] ?? 'isolir' }}">
      </div>
      <div class="col-md-6">
        <label class="form-label">App URL (untuk link WA)</label>
        <input type="text" name="settings[app_url]" class="form-control"
               value="{{ $settings['app_url'] ?? config('app.url') }}">
      </div>
    </div>
    <div class="alert alert-light border mt-3 small">
      <i class="bi bi-info-circle"></i>
      Webhook URL untuk gateway:<br>
      Midtrans: <code>{{ url('/webhook/midtrans') }}</code><br>
      Xendit: <code>{{ url('/webhook/xendit') }}</code><br>
      Tripay: <code>{{ url('/webhook/tripay') }}</code><br>
      <span class="text-muted">Cek expiry otomatis berjalan terpusat (cron sistem) — tidak perlu diatur di sini.</span>
    </div>
  </div>
</div>

<div class="d-flex gap-2">
  <button type="submit" class="btn btn-primary">
    <i class="bi bi-save"></i> Simpan Pengaturan
  </button>
</div>
</form>

{{-- Logo upload form — HARUS di luar form utama (nested form = HTML tidak valid, menutup form utama lebih awal & mematikan tombol Simpan). Input file di atas terhubung lewat atribut form="logoUploadForm". --}}
<form method="POST" action="{{ route('settings.payment.logo') }}" enctype="multipart/form-data" id="logoUploadForm" class="d-none">
  @csrf
</form>

{{-- Hidden form for test WA (can't nest inside main form) --}}
<form method="POST" action="{{ route('settings.payment.test-wa') }}" id="testWaForm" class="d-none">
  @csrf
  <input type="hidden" name="test_phone" id="testPhoneHidden">
</form>
<script>
function submitTestWa() {
  var phone = document.getElementById('testPhone').value.trim();
  if (!phone) { alert('Isi nomor WhatsApp dulu.'); return; }
  document.getElementById('testPhoneHidden').value = phone;
  document.getElementById('testWaForm').submit();
}
</script>
@endsection
