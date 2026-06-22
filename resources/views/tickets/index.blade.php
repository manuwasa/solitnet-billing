@extends('layouts.admin')
@section('title', 'Tiket Dukungan')

@section('content')
@include('partials.status')

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <div class="d-flex gap-2">
    @foreach(['open'=>'Terbuka','in_progress'=>'Diproses','closed'=>'Ditutup','all'=>'Semua'] as $s => $label)
      <a href="{{ route('tickets.index', ['status' => $s]) }}"
         class="btn btn-sm {{ $status === $s ? 'btn-primary' : 'btn-outline-secondary' }}">
        {{ $label }}
      </a>
    @endforeach
  </div>
</div>

<div class="card sn-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>#</th>
          <th>Nama / Username</th>
          <th>Subjek</th>
          <th>Prioritas</th>
          <th>Status</th>
          <th>Balasan</th>
          <th>Dibuat</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @forelse($tickets as $t)
          <tr>
            <td class="text-muted small">{{ $t->id }}</td>
            <td>
              <div class="fw-semibold">{{ $t->customer_name }}</div>
              @if($t->ppp_username)<div class="text-muted small">{{ $t->ppp_username }}</div>@endif
            </td>
            <td>{{ Str::limit($t->subject, 50) }}</td>
            <td>
              @php $badge = match($t->priority) { 'high'=>'danger','normal'=>'secondary',default=>'light text-dark' }; @endphp
              <span class="badge bg-{{ $badge }}">{{ ucfirst($t->priority) }}</span>
            </td>
            <td>
              @php $sbadge = match($t->status->value) { 'open'=>'success','in_progress'=>'warning text-dark',default=>'secondary' }; @endphp
              <span class="badge bg-{{ $sbadge }}">{{ match($t->status->value) { 'open'=>'Terbuka','in_progress'=>'Diproses',default=>'Ditutup' } }}</span>
            </td>
            <td class="text-center">{{ $t->replies_count }}</td>
            <td class="text-muted small">{{ $t->created_at->format('d/m/Y H:i') }}</td>
            <td>
              <a href="{{ route('tickets.show', $t) }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-chat-text"></i> Lihat
              </a>
            </td>
          </tr>
        @empty
          <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada tiket.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-3">{{ $tickets->links() }}</div>
@endsection
