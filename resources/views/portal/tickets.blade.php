@extends('layouts.portal')
@section('title', 'Tiket Saya')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h5 class="fw-bold mb-0"><i class="bi bi-headset"></i> Tiket Saya</h5>
  <div class="d-flex gap-2">
    <a href="{{ route('portal.dashboard') }}" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-arrow-left"></i> Dashboard
    </a>
    <a href="{{ route('tickets.create') }}" class="btn btn-sm btn-primary">
      <i class="bi bi-plus"></i> Buka Tiket Baru
    </a>
  </div>
</div>

<div class="portal-card card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>#</th>
          <th>Subjek</th>
          <th>Prioritas</th>
          <th>Status</th>
          <th>Balasan</th>
          <th>Dibuat</th>
        </tr>
      </thead>
      <tbody>
        @forelse($tickets as $t)
          <tr>
            <td class="text-muted small">{{ $t->id }}</td>
            <td>{{ Str::limit($t->subject, 60) }}</td>
            <td>
              @php $pb = match($t->priority){ 'high'=>'danger','normal'=>'secondary',default=>'light text-dark' }; @endphp
              <span class="badge bg-{{ $pb }}">{{ ucfirst($t->priority) }}</span>
            </td>
            <td>
              @php $sb = match($t->status->value){ 'open'=>'success','in_progress'=>'warning text-dark',default=>'secondary' }; @endphp
              <span class="badge bg-{{ $sb }}">{{ match($t->status->value){ 'open'=>'Terbuka','in_progress'=>'Diproses',default=>'Ditutup' } }}</span>
            </td>
            <td class="text-center">{{ $t->replies->count() }}</td>
            <td class="text-muted small">{{ $t->created_at->format('d/m/Y H:i') }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="text-center text-muted py-5">
              <i class="bi bi-chat-dots fs-2 d-block mb-2"></i>
              Belum ada tiket.
              <a href="{{ route('tickets.create') }}" class="d-block mt-2">Buka tiket pertama Anda</a>
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-3">{{ $tickets->links() }}</div>
@endsection
