@extends('platform.layout')
@section('title', $plan ? 'Edit Paket' : 'Tambah Paket')

@section('content')
<div class="row justify-content-center"><div class="col-lg-7">
<div class="card pf-card p-4">
    <h5 class="fw-semibold mb-4"><i class="bi bi-box"></i> {{ $plan ? 'Edit Paket: '.$plan->name : 'Tambah Paket' }}</h5>

    <form method="POST" action="{{ $plan ? route('platform.plans.update', $plan) : route('platform.plans.store') }}">
        @csrf
        @if($plan) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Nama Paket <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $plan->name ?? '') }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Harga (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="price" class="form-control" min="0" value="{{ old('price', $plan->price ?? 0) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Periode</label>
                <select name="billing_period" class="form-select">
                    <option value="monthly" @selected(old('billing_period', $plan->billing_period ?? 'monthly')==='monthly')>Bulanan</option>
                    <option value="yearly" @selected(old('billing_period', $plan->billing_period ?? '')==='yearly')>Tahunan</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Max Router</label>
                <input type="number" name="max_routers" class="form-control" min="1" value="{{ old('max_routers', $plan->max_routers ?? '') }}" placeholder="kosong = ∞">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Max Pelanggan</label>
                <input type="number" name="max_customers" class="form-control" min="1" value="{{ old('max_customers', $plan->max_customers ?? '') }}" placeholder="kosong = ∞">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Urutan</label>
                <input type="number" name="sort_order" class="form-control" min="0" value="{{ old('sort_order', $plan->sort_order ?? 0) }}">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <div class="form-check">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="actv" @checked(old('is_active', $plan->is_active ?? true))>
                    <label class="form-check-label" for="actv">Aktif</label>
                </div>
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Fitur</label>
                @php $current = old('features', $plan->features ?? []); @endphp
                <div class="row g-2">
                    @foreach($allFeatures as $f)
                    <div class="col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="features[]" value="{{ $f }}" id="f_{{ $f }}" @checked(in_array($f, $current))>
                            <label class="form-check-label" for="f_{{ $f }}">{{ $f }}</label>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button class="btn" style="background:var(--pf2);color:#fff"><i class="bi bi-check-lg"></i> Simpan</button>
            <a href="{{ route('platform.plans.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
</div></div>
@endsection
