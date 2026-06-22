@extends('layouts.admin')
@section('title', 'Voucher — Cetak Ulang')

@section('content')
@include('partials.status')

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <p class="text-muted mb-0">Batch voucher yang sudah dibuat. Klik cetak untuk mencetak ulang.</p>
    <div class="d-flex gap-2">
        <form method="GET" class="d-flex gap-2">
            <select name="profile" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="all" @selected($filter==='all')>Semua profile</option>
                @foreach ($profiles as $p)
                    <option value="{{ $p['name'] }}" @selected($filter===$p['name'])>{{ $p['name'] }}</option>
                @endforeach
            </select>
        </form>
        <a href="{{ route('vouchers.index') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg"></i> Generate Baru
        </a>
    </div>
</div>

@if(empty($batches))
    <div class="card sn-card"><div class="card-body text-center text-muted py-5">
        {{ $connected ? 'Belum ada batch voucher (user dengan komentar).' : 'Router tidak terhubung.' }}
    </div></div>
@else
<div class="row g-3">
    @foreach($batches as $b)
    <div class="col-md-6 col-xl-4">
        <div class="card sn-card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <div class="fw-bold"><i class="bi bi-ticket-perforated text-primary"></i> {{ $b['comment'] }}</div>
                        <div class="small text-muted">Profile: {{ $b['profile'] }}</div>
                    </div>
                    <span class="badge bg-light text-dark border">{{ $b['count'] }} voucher</span>
                </div>
                <div class="small text-muted mb-3">
                    Terpakai: {{ $b['used'] }} / {{ $b['count'] }}
                    <div class="progress mt-1" style="height:5px">
                        <div class="progress-bar bg-success" style="width: {{ $b['count'] ? round($b['used']/$b['count']*100) : 0 }}%"></div>
                    </div>
                </div>
                <div class="btn-group btn-group-sm w-100">
                    <a href="{{ route('vouchers.print', ['commt' => $b['comment']]) }}" target="_blank" class="btn btn-outline-primary">
                        <i class="bi bi-printer"></i> A4
                    </a>
                    <a href="{{ route('vouchers.print', ['commt' => $b['comment'], 'small' => 1]) }}" target="_blank" class="btn btn-outline-primary">
                        Kecil
                    </a>
                    <a href="{{ route('vouchers.print', ['commt' => $b['comment'], 'thermal' => 1]) }}" target="_blank" class="btn btn-outline-primary">
                        Thermal
                    </a>
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endif
@endsection
