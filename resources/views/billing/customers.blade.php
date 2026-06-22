@extends('layouts.admin')
@section('title', 'Data Billing Pelanggan')

@section('content')
@include('partials.status')

@if(session('pay_link'))
<div class="alert alert-info">
  <div class="fw-semibold mb-2"><i class="bi bi-link-45deg"></i> Link pembayaran untuk {{ session('pay_user') }}</div>
  <div class="input-group input-group-sm mb-2" style="max-width:680px">
    <input type="text" class="form-control" id="payLink" value="{{ session('pay_link') }}" readonly>
    <button class="btn btn-primary" type="button" onclick="salinLink()"><i class="bi bi-clipboard"></i> Salin</button>
  </div>
  @if(session('pay_wa'))
    <a href="{{ session('pay_wa') }}" target="_blank" class="btn btn-sm btn-success">
      <i class="bi bi-whatsapp"></i> Kirim via WhatsApp Saya
    </a>
    <span class="small text-muted ms-2">Membuka WhatsApp Anda dengan pesan + link sudah terisi (tanpa Wablas).</span>
  @endif
</div>
@endif

<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="text-muted small mb-0">Data billing PPPoE. Pilih pelanggan dari daftar PPP Secrets untuk mengisi data billing.</p>
  <a href="{{ route('ppp.secrets.index') }}" class="btn btn-sm btn-outline-primary">
    <i class="bi bi-people"></i> PPP Secrets
  </a>
</div>

<div class="card sn-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Router</th>
          <th>Username</th>
          <th>No. HP</th>
          <th>Paket Aktif</th>
          <th>Paket Isolir</th>
          <th class="text-end">Tagihan</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse($customers as $c)
          <tr>
            <td class="text-muted small">{{ $routers[$c->router_session] ?? $c->router_session }}</td>
            <td class="fw-semibold">{{ $c->ppp_username }}</td>
            <td>{{ $c->phone ?: '—' }}</td>
            <td>{{ $c->active_profile ?: '—' }}</td>
            <td>{{ $c->isolir_profile ?: '—' }}</td>
            <td class="text-end">Rp {{ number_format($c->amount, 0, ',', '.') }}</td>
            <td class="text-end text-nowrap">
              <a href="{{ route('billing.customers.edit', ['router_id' => $c->router_session, 'username' => $c->ppp_username]) }}"
                 class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>

              <form method="POST" action="{{ route('billing.activate') }}" class="d-inline">
                @csrf
                <input type="hidden" name="router_id" value="{{ $c->router_session }}">
                <input type="hidden" name="username" value="{{ $c->ppp_username }}">
                <button class="btn btn-sm btn-outline-success" title="Aktifkan" onclick="return confirm('Aktifkan {{ $c->ppp_username }}?')">
                  <i class="bi bi-play-circle"></i>
                </button>
              </form>

              <form method="POST" action="{{ route('billing.isolir') }}" class="d-inline">
                @csrf
                <input type="hidden" name="router_id" value="{{ $c->router_session }}">
                <input type="hidden" name="username" value="{{ $c->ppp_username }}">
                <button class="btn btn-sm btn-outline-warning" title="Isolir" onclick="return confirm('Isolir {{ $c->ppp_username }}?')">
                  <i class="bi bi-pause-circle"></i>
                </button>
              </form>

              <form method="POST" action="{{ route('billing.manual-link') }}" class="d-inline">
                @csrf
                <input type="hidden" name="router_id" value="{{ $c->router_session }}">
                <input type="hidden" name="username" value="{{ $c->ppp_username }}">
                <button class="btn btn-sm btn-outline-secondary" title="Buat Link Bayar (manual / salin)">
                  <i class="bi bi-link-45deg"></i>
                </button>
              </form>

              <form method="POST" action="{{ route('billing.confirm-pay') }}" class="d-inline">
                @csrf
                <input type="hidden" name="router_id" value="{{ $c->router_session }}">
                <input type="hidden" name="username" value="{{ $c->ppp_username }}">
                <button class="btn btn-sm btn-outline-success" title="Konfirmasi Bayar (transfer diterima → aktif & lunas)"
                        onclick="return confirm('Konfirmasi pembayaran {{ $c->ppp_username }} sudah diterima? Layanan akan diaktifkan & dicatat lunas.')">
                  <i class="bi bi-cash-coin"></i>
                </button>
              </form>

              <form method="POST" action="{{ route('billing.send-link') }}" class="d-inline">
                @csrf
                <input type="hidden" name="router_id" value="{{ $c->router_session }}">
                <input type="hidden" name="username" value="{{ $c->ppp_username }}">
                <button class="btn btn-sm btn-outline-info" title="Kirim Link via Wablas (otomatis)" onclick="return confirm('Kirim link via Wablas ke {{ $c->ppp_username }}?')">
                  <i class="bi bi-whatsapp"></i>
                </button>
              </form>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="text-center text-muted py-4">Belum ada data billing.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div class="mt-3">{{ $customers->links() }}</div>
@endsection

@push('scripts')
<script>
function salinLink() {
  var el = document.getElementById('payLink');
  el.select(); el.setSelectionRange(0, 99999);
  navigator.clipboard.writeText(el.value);
}
</script>
@endpush
