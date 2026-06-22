@extends('layouts.admin')
@section('title', 'IP Bindings')

@section('content')
@include('partials.status')

<div class="card sn-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>MAC</th><th>Address</th><th>To Address</th><th>Type</th><th>Status</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse ($bindings as $b)
                @php $disabled = ($b['disabled'] ?? 'false') === 'true'; @endphp
                <tr>
                    <td class="small">{{ $b['mac-address'] ?? '' }}</td>
                    <td class="text-muted">{{ $b['address'] ?? '' }}</td>
                    <td class="text-muted">{{ $b['to-address'] ?? '' }}</td>
                    <td>{{ $b['type'] ?? '' }}</td>
                    <td>@if($disabled)<span class="badge bg-danger">disabled</span>@else<span class="badge bg-success">enabled</span>@endif</td>
                    <td class="text-end text-nowrap">
                        <form method="POST" action="{{ route('hotspot.bindings.toggle') }}" class="d-inline">@csrf
                            <input type="hidden" name="id" value="{{ $b['.id'] }}">
                            <input type="hidden" name="disabled" value="{{ $disabled ? 'no' : 'yes' }}">
                            <button class="btn btn-sm btn-outline-{{ $disabled ? 'success' : 'warning' }}"><i class="bi bi-{{ $disabled ? 'play' : 'pause' }}"></i></button>
                        </form>
                        <form method="POST" action="{{ route('hotspot.bindings.destroy') }}" class="d-inline" onsubmit="return confirm('Hapus binding (termasuk queue/scheduler/arp/lease terkait)?')">@csrf @method('DELETE')
                            <input type="hidden" name="id" value="{{ $b['.id'] }}">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">{{ $connected ? 'Tidak ada IP binding.' : 'Router tidak terhubung.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
