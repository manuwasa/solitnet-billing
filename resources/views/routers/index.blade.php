@extends('layouts.admin')
@section('title', 'Router')

@section('content')
@include('partials.status')

<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0">Daftar router MikroTik (diimpor dari konfigurasi lama).</p>
    <a href="{{ route('routers.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambah Router</a>
</div>

<div class="card sn-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Sesi</th><th>Host</th><th>API User</th><th>Aktif</th><th>Status</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse ($routers as $r)
                <tr>
                    <td class="fw-semibold">{{ $r->session_name }}</td>
                    <td class="text-muted">{{ $r->host ?: '—' }}:{{ $r->port }}</td>
                    <td>{{ $r->api_user ?: '—' }}</td>
                    <td>@if($r->is_active)<span class="badge bg-success">ya</span>@else<span class="badge bg-secondary">tidak</span>@endif</td>
                    <td><span class="badge bg-secondary status-cell">belum diuji</span></td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-sm btn-outline-secondary btn-test" data-url="{{ route('routers.test', $r) }}" @disabled(!$r->host) title="Tes koneksi"><i class="bi bi-plug"></i></button>
                        <form method="POST" action="{{ route('routers.select', $r) }}" class="d-inline">@csrf
                            <button class="btn btn-sm btn-outline-primary" title="Jadikan aktif"><i class="bi bi-check2-circle"></i></button>
                        </form>
                        <a href="{{ route('routers.edit', $r) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('routers.reboot', $r) }}" class="d-inline"
                              onsubmit="return confirm('Reboot router {{ $r->session_name }}? Router akan restart!')">@csrf
                            <button class="btn btn-sm btn-outline-warning" title="Reboot" @disabled(!$r->host)><i class="bi bi-arrow-repeat"></i></button>
                        </form>
                        <form method="POST" action="{{ route('routers.shutdown', $r) }}" class="d-inline"
                              onsubmit="return confirm('Shutdown router {{ $r->session_name }}? Router akan MATI!')">@csrf
                            <button class="btn btn-sm btn-outline-danger" title="Shutdown" @disabled(!$r->host)><i class="bi bi-power"></i></button>
                        </form>
                        <form method="POST" action="{{ route('routers.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Hapus router {{ $r->session_name }}?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Hapus dari panel"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada router.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.btn-test').forEach(btn => btn.addEventListener('click', async () => {
    const badge = btn.closest('tr').querySelector('.status-cell');
    const html = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    badge.className = 'badge bg-warning text-dark status-cell'; badge.textContent = 'menghubungkan…';
    try {
        const data = await (await fetch(btn.dataset.url, {headers:{'X-Requested-With':'XMLHttpRequest'}})).json();
        badge.className = 'badge ' + (data.ok ? 'bg-success' : 'bg-danger') + ' status-cell';
        badge.textContent = data.ok ? ('OK: ' + data.identity) : 'gagal'; badge.title = data.message || '';
    } catch(e){ badge.className='badge bg-danger status-cell'; badge.textContent='error'; }
    finally { btn.disabled=false; btn.innerHTML=html; }
}));
</script>
@endpush
