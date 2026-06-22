@extends('platform.layout')
@section('title', 'Paket')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="bi bi-box"></i> Paket Langganan</h5>
    <a href="{{ route('platform.plans.create') }}" class="btn btn-sm" style="background:var(--pf2);color:#fff">
        <i class="bi bi-plus-lg"></i> Tambah Paket
    </a>
</div>

<div class="card pf-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Paket</th><th>Harga</th><th>Router</th><th>Pelanggan</th><th>Fitur</th><th>Aktif</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse($plans as $p)
                <tr>
                    <td class="fw-semibold">{{ $p->name }}</td>
                    <td>Rp {{ number_format($p->price, 0, ',', '.') }}<span class="text-muted small">/{{ $p->billing_period === 'yearly' ? 'th' : 'bln' }}</span></td>
                    <td>{{ $p->max_routers ?? '∞' }}</td>
                    <td>{{ $p->max_customers ?? '∞' }}</td>
                    <td><span class="small text-muted">{{ count($p->features ?? []) }} fitur</span></td>
                    <td>@if($p->is_active)<span class="badge bg-success">ya</span>@else<span class="badge bg-secondary">tidak</span>@endif</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('platform.plans.edit', $p) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('platform.plans.destroy', $p) }}" class="d-inline" onsubmit="return confirm('Hapus paket {{ $p->name }}?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada paket.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
