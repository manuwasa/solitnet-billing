@extends('layouts.admin')
@section('title', 'System Scheduler')

@section('content')
@include('partials.status')

<div class="card sn-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Nama</th><th>Start</th><th>Interval</th><th>Next Run</th><th>Status</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse ($schedulers as $s)
                @php $disabled = ($s['disabled'] ?? 'false') === 'true'; @endphp
                <tr>
                    <td class="fw-semibold">{{ $s['name'] ?? '' }}</td>
                    <td class="small text-muted">{{ $s['start-date'] ?? '' }} {{ $s['start-time'] ?? '' }}</td>
                    <td>{{ $s['interval'] ?? '' }}</td>
                    <td class="small text-muted">{{ $s['next-run'] ?? '' }}</td>
                    <td>@if($disabled)<span class="badge bg-danger">disabled</span>@else<span class="badge bg-success">enabled</span>@endif</td>
                    <td class="text-end text-nowrap">
                        <form method="POST" action="{{ route('system.scheduler.toggle') }}" class="d-inline">@csrf
                            <input type="hidden" name="id" value="{{ $s['.id'] }}">
                            <input type="hidden" name="disabled" value="{{ $disabled ? 'no' : 'yes' }}">
                            <button class="btn btn-sm btn-outline-{{ $disabled ? 'success' : 'warning' }}"><i class="bi bi-{{ $disabled ? 'play' : 'pause' }}"></i></button>
                        </form>
                        <form method="POST" action="{{ route('system.scheduler.destroy') }}" class="d-inline" onsubmit="return confirm('Hapus scheduler {{ $s['name'] ?? '' }}?')">@csrf @method('DELETE')
                            <input type="hidden" name="id" value="{{ $s['.id'] }}">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">{{ $connected ? 'Tidak ada scheduler.' : 'Router tidak terhubung.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
