@extends('layouts.admin')
@section('title', 'Hotspot Users')

@section('content')
@include('partials.status')

<div class="d-flex justify-content-between align-items-start mb-3 gap-2 flex-wrap">
    <div class="d-flex gap-2 flex-wrap">
        {{-- Profile filter --}}
        <form method="GET" class="d-flex gap-2">
            <select name="profile" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="all" @selected($filter==='all')>Semua profile</option>
                @foreach ($profiles as $p)
                    <option value="{{ $p['name'] }}" @selected($filter===$p['name'])>{{ $p['name'] }}</option>
                @endforeach
            </select>
        </form>

        {{-- Remove by comment --}}
        <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalRemoveByComment">
            <i class="bi bi-chat-x"></i> Hapus by Comment
        </button>

        {{-- Remove expired --}}
        <form method="POST" action="{{ route('hotspot.users.remove-expired') }}"
              onsubmit="return confirm('Hapus semua user kadaluarsa (limit-uptime = 1s)?')">
            @csrf
            <button class="btn btn-sm btn-outline-danger">
                <i class="bi bi-trash"></i> Hapus Kadaluarsa
            </button>
        </form>

        {{-- Export --}}
        <div class="btn-group">
            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-download"></i> Export
            </button>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="{{ route('hotspot.users.export', ['profile' => $filter, 'format' => 'csv']) }}">
                    <i class="bi bi-filetype-csv"></i> CSV (spreadsheet)</a></li>
                <li><a class="dropdown-item" href="{{ route('hotspot.users.export', ['profile' => $filter, 'format' => 'script']) }}">
                    <i class="bi bi-filetype-txt"></i> Script MikroTik (.rsc)</a></li>
            </ul>
        </div>
    </div>
    <a href="{{ route('hotspot.users.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-person-plus"></i> Tambah User
    </a>
</div>

{{-- Remove by comment modal --}}
<div class="modal fade" id="modalRemoveByComment" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header py-2">
        <h6 class="modal-title">Hapus User by Comment</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="{{ route('hotspot.users.remove-by-comment') }}"
            onsubmit="return confirm('Hapus SEMUA user dengan komentar ini?')">
        @csrf
        <div class="modal-body">
          <label class="form-label fw-semibold small">Komentar (exact match)</label>
          <input type="text" name="comment" class="form-control form-control-sm"
                 placeholder="contoh: promo-agustus-123-08.15.24" required>
          <div class="form-text">Semua user dengan comment persis ini akan dihapus beserta script dan scheduler-nya.</div>
        </div>
        <div class="modal-footer py-2">
          <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-trash"></i> Hapus</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="card sn-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Nama</th><th>Profile</th><th>Uptime/Limit</th><th>Comment</th><th>Status</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse ($users as $u)
                @php $disabled = ($u['disabled'] ?? 'false') === 'true'; @endphp
                <tr>
                    <td class="fw-semibold">{{ $u['name'] ?? '' }}</td>
                    <td>{{ $u['profile'] ?? '' }}</td>
                    <td class="small text-muted">{{ $u['uptime'] ?? '0s' }} / {{ $u['limit-uptime'] ?? '0' }}</td>
                    <td class="small text-muted">{{ $u['comment'] ?? '' }}</td>
                    <td>@if($disabled)<span class="badge bg-danger">disabled</span>@else<span class="badge bg-success">enabled</span>@endif</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('hotspot.users.edit', ['id' => $u['.id']]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('hotspot.users.toggle') }}" class="d-inline">@csrf
                            <input type="hidden" name="id" value="{{ $u['.id'] }}">
                            <input type="hidden" name="disabled" value="{{ $disabled ? 'no' : 'yes' }}">
                            <button class="btn btn-sm btn-outline-{{ $disabled ? 'success' : 'warning' }}"><i class="bi bi-{{ $disabled ? 'play' : 'pause' }}"></i></button>
                        </form>
                        <form method="POST" action="{{ route('hotspot.users.reset') }}" class="d-inline" onsubmit="return confirm('Reset user {{ $u['name'] ?? '' }}?')">@csrf
                            <input type="hidden" name="id" value="{{ $u['.id'] }}">
                            <button class="btn btn-sm btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></button>
                        </form>
                        <form method="POST" action="{{ route('hotspot.users.destroy') }}" class="d-inline" onsubmit="return confirm('Hapus user {{ $u['name'] ?? '' }}?')">@csrf @method('DELETE')
                            <input type="hidden" name="id" value="{{ $u['.id'] }}">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">{{ $connected ? 'Tidak ada user.' : 'Router tidak terhubung.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
