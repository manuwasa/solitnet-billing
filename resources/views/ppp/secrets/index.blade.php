@extends('layouts.admin')
@section('title', 'PPPoE Secrets')

@section('content')
@include('partials.status')

<div class="d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
    <form method="GET" class="d-flex gap-2">
        <select name="profile" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="all" @selected($filter==='all')>Semua profile</option>
            @foreach ($profiles as $p)
                <option value="{{ $p['name'] }}" @selected($filter===$p['name'])>{{ $p['name'] }}</option>
            @endforeach
        </select>
    </form>
    <a href="{{ route('ppp.secrets.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-person-plus"></i> Tambah Secret</a>
</div>

<div class="card sn-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Nama</th><th>Profile</th><th>Service</th><th>Caller ID</th><th>Status</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse ($secrets as $s)
                @php $disabled = ($s['disabled'] ?? 'false') === 'true'; @endphp
                <tr>
                    <td class="fw-semibold">{{ $s['name'] ?? '' }}</td>
                    <td>{{ $s['profile'] ?? '' }}</td>
                    <td><span class="badge bg-light text-dark">{{ $s['service'] ?? 'any' }}</span></td>
                    <td class="text-muted">{{ $s['caller-id'] ?? '' }}</td>
                    <td>@if($disabled)<span class="badge bg-danger">disabled</span>@else<span class="badge bg-success">enabled</span>@endif</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('ppp.secrets.edit', ['id' => $s['.id']]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('ppp.secrets.toggle') }}" class="d-inline">
                            @csrf
                            <input type="hidden" name="id" value="{{ $s['.id'] }}">
                            <input type="hidden" name="disabled" value="{{ $disabled ? 'no' : 'yes' }}">
                            <button class="btn btn-sm btn-outline-{{ $disabled ? 'success' : 'warning' }}" title="{{ $disabled ? 'Aktifkan' : 'Nonaktifkan' }}">
                                <i class="bi bi-{{ $disabled ? 'play' : 'pause' }}"></i>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('ppp.secrets.destroy') }}" class="d-inline" onsubmit="return confirm('Hapus secret {{ $s['name'] ?? '' }}?')">
                            @csrf @method('DELETE')
                            <input type="hidden" name="id" value="{{ $s['.id'] }}">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">
                    {{ $connected ? 'Tidak ada secret.' : 'Router tidak terhubung.' }}
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
