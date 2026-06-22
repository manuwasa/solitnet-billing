@extends('platform.layout')
@section('title', $tenant->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="bi bi-buildings"></i> {{ $tenant->name }}
        @include('platform.tenants._status', ['status' => $tenant->status])
    </h5>
    <div class="d-flex gap-2">
        <a href="{{ route('platform.tenants.edit', $tenant) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Edit</a>
        <a href="{{ route('platform.tenants.index') }}" class="btn btn-sm btn-outline-secondary">Kembali</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card pf-card p-3">
            <h6 class="fw-semibold mb-3">Detail</h6>
            <table class="table table-sm mb-0">
                <tr><td class="text-muted">Paket</td><td class="text-end fw-semibold">{{ $tenant->plan->name ?? '—' }}</td></tr>
                <tr><td class="text-muted">Status</td><td class="text-end">@include('platform.tenants._status', ['status' => $tenant->status])</td></tr>
                <tr><td class="text-muted">Aktif s/d</td><td class="text-end">{{ $tenant->active_until?->format('d/m/Y') ?? '—' }}</td></tr>
                <tr><td class="text-muted">Owner</td><td class="text-end">{{ $tenant->owner_name ?? '—' }}</td></tr>
                <tr><td class="text-muted">Email</td><td class="text-end">{{ $tenant->owner_email ?? '—' }}</td></tr>
                <tr><td class="text-muted">HP</td><td class="text-end">{{ $tenant->owner_phone ?? '—' }}</td></tr>
            </table>
        </div>
    </div>
    <div class="col-md-8">
        <div class="row g-3 mb-3">
            <div class="col-4"><div class="card pf-card text-center py-3"><div class="fs-3 fw-bold">{{ $counts['users'] }}</div><div class="small text-muted">User</div></div></div>
            <div class="col-4"><div class="card pf-card text-center py-3"><div class="fs-3 fw-bold">{{ $counts['routers'] }}</div><div class="small text-muted">Router</div></div></div>
            <div class="col-4"><div class="card pf-card text-center py-3"><div class="fs-3 fw-bold">{{ $counts['customers'] }}</div><div class="small text-muted">Pelanggan</div></div></div>
        </div>

        <div class="card pf-card">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-people"></i> User Tenant</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Nama</th><th>Email</th><th>Role</th></tr></thead>
                    <tbody>
                    @forelse($admins as $u)
                        <tr><td>{{ $u->name }}</td><td>{{ $u->email }}</td>
                            <td>@foreach($u->roles as $r)<span class="badge bg-secondary">{{ $r->name }}</span>@endforeach</td></tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">Belum ada user.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3 d-flex gap-2">
            @if($tenant->status->value !== 'suspended')
                <form method="POST" action="{{ route('platform.tenants.status', $tenant) }}" onsubmit="return confirm('Suspend tenant ini?')">
                    @csrf <input type="hidden" name="status" value="suspended">
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-pause-circle"></i> Suspend</button>
                </form>
            @else
                <form method="POST" action="{{ route('platform.tenants.status', $tenant) }}">
                    @csrf <input type="hidden" name="status" value="active">
                    <button class="btn btn-sm btn-outline-success"><i class="bi bi-play-circle"></i> Aktifkan</button>
                </form>
            @endif
            @if($tenant->slug !== 'solitnet')
                <form method="POST" action="{{ route('platform.tenants.destroy', $tenant) }}" onsubmit="return confirm('Hapus tenant {{ $tenant->name }}? (hanya jika tanpa data)')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Hapus</button>
                </form>
            @endif
        </div>
    </div>
</div>

{{-- Billing / Invoices --}}
<div class="card pf-card mt-3">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-receipt"></i> Tagihan Langganan</span>
        <form method="POST" action="{{ route('platform.invoices.store', $tenant) }}" class="d-flex gap-2 align-items-center">
            @csrf
            <div class="input-group input-group-sm" style="width:auto">
                <span class="input-group-text">Rp</span>
                <input type="number" name="amount" class="form-control" style="max-width:140px"
                       value="{{ $tenant->plan->price ?? 0 }}" min="0" placeholder="jumlah">
            </div>
            <button class="btn btn-sm" style="background:var(--pf2);color:#fff"><i class="bi bi-plus-lg"></i> Buat Invoice</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr><th>Tanggal</th><th>Periode</th><th class="text-end">Jumlah</th><th>Metode</th><th>Status</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse($invoices as $inv)
                <tr>
                    <td class="text-muted small">{{ $inv->created_at->format('d/m/Y') }}</td>
                    <td class="small">{{ $inv->period_start?->format('d/m/y') }} – {{ $inv->period_end?->format('d/m/y') }}</td>
                    <td class="text-end fw-semibold">Rp {{ number_format((float)$inv->amount, 0, ',', '.') }}</td>
                    <td class="small text-muted">{{ $inv->method }}</td>
                    <td>
                        @if($inv->status->value === 'paid')
                            <span class="badge bg-success">Lunas</span>
                        @elseif($inv->status->value === 'cancelled')
                            <span class="badge bg-secondary">Batal</span>
                        @else
                            <span class="badge bg-warning text-dark">Pending</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        @if($inv->status->value === 'pending')
                            <form method="POST" action="{{ route('platform.invoices.paid', $inv) }}" class="d-inline"
                                  onsubmit="return confirm('Tandai lunas? Langganan {{ $tenant->name }} diperpanjang s/d {{ $inv->period_end?->format('d/m/Y') }}.')">
                                @csrf
                                <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Tandai Lunas</button>
                            </form>
                            <form method="POST" action="{{ route('platform.invoices.destroy', $inv) }}" class="d-inline" onsubmit="return confirm('Batalkan invoice?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button>
                            </form>
                        @elseif($inv->status->value === 'paid')
                            <span class="text-muted small">{{ $inv->paid_at?->format('d/m/Y') }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-3">Belum ada tagihan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
