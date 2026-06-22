@extends('platform.layout')
@section('title', 'Tenant')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="bi bi-buildings"></i> Tenant (ISP)</h5>
    <a href="{{ route('platform.tenants.create') }}" class="btn btn-sm" style="background:var(--pf2);color:#fff">
        <i class="bi bi-plus-lg"></i> Tambah Tenant
    </a>
</div>

<div class="card pf-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Nama</th><th>Paket</th><th>Status</th><th>User</th><th>Aktif s/d</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse($tenants as $t)
                <tr>
                    <td class="fw-semibold"><a href="{{ route('platform.tenants.show', $t) }}">{{ $t->name }}</a>
                        @if($t->slug === 'solitnet')<span class="badge bg-dark ms-1">utama</span>@endif
                    </td>
                    <td>{{ $t->plan->name ?? '—' }}</td>
                    <td>@include('platform.tenants._status', ['status' => $t->status])</td>
                    <td>{{ $userCounts[$t->id] ?? 0 }}</td>
                    <td class="text-muted small">{{ $t->active_until?->format('d/m/Y') ?? '—' }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('platform.tenants.show', $t) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('platform.tenants.edit', $t) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        @if($t->status->value !== 'suspended')
                            <form method="POST" action="{{ route('platform.tenants.status', $t) }}" class="d-inline" onsubmit="return confirm('Suspend {{ $t->name }}? Login tenant akan diblokir.')">
                                @csrf <input type="hidden" name="status" value="suspended">
                                <button class="btn btn-sm btn-outline-danger" title="Suspend"><i class="bi bi-pause-circle"></i></button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('platform.tenants.status', $t) }}" class="d-inline">
                                @csrf <input type="hidden" name="status" value="active">
                                <button class="btn btn-sm btn-outline-success" title="Aktifkan"><i class="bi bi-play-circle"></i></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada tenant.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
