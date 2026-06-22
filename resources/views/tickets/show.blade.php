@extends('layouts.admin')
@section('title', 'Tiket #' . $ticket->id)

@section('content')
@include('partials.status')

<div class="row g-3">
<div class="col-lg-8">
  <div class="card sn-card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h5 class="mb-0">#{{ $ticket->id }} — {{ $ticket->subject }}</h5>
      <div class="d-flex gap-2">
        @php $sbadge = match($ticket->status->value) { 'open'=>'success','in_progress'=>'warning text-dark',default=>'secondary' }; @endphp
        <span class="badge bg-{{ $sbadge }}">{{ match($ticket->status->value) { 'open'=>'Terbuka','in_progress'=>'Diproses',default=>'Ditutup' } }}</span>
      </div>
    </div>
    <div class="card-body">
      {{-- Original message --}}
      <div class="d-flex gap-3 mb-4">
        <div class="flex-shrink-0">
          <div class="rounded-circle bg-light d-flex align-items-center justify-content-center" style="width:40px;height:40px">
            <i class="bi bi-person text-muted"></i>
          </div>
        </div>
        <div class="flex-grow-1">
          <div class="fw-semibold">{{ $ticket->customer_name }} <span class="text-muted fw-normal small">{{ $ticket->created_at->format('d/m/Y H:i') }}</span></div>
          <div class="mt-1 bg-light rounded p-3 small">{{ $ticket->message }}</div>
        </div>
      </div>

      {{-- Replies --}}
      @foreach($ticket->replies as $reply)
      <div class="d-flex gap-3 mb-3 {{ $reply->author_type === 'admin' ? 'flex-row-reverse' : '' }}">
        <div class="flex-shrink-0">
          <div class="rounded-circle d-flex align-items-center justify-content-center {{ $reply->author_type === 'admin' ? 'bg-primary' : 'bg-light' }}" style="width:40px;height:40px">
            <i class="bi {{ $reply->author_type === 'admin' ? 'bi-headset text-white' : 'bi-person text-muted' }}"></i>
          </div>
        </div>
        <div class="flex-grow-1">
          <div class="fw-semibold {{ $reply->author_type === 'admin' ? 'text-end' : '' }}">
            {{ $reply->author_name ?: ucfirst($reply->author_type) }}
            <span class="text-muted fw-normal small">{{ $reply->created_at->format('d/m/Y H:i') }}</span>
          </div>
          <div class="mt-1 rounded p-3 small {{ $reply->author_type === 'admin' ? 'bg-primary bg-opacity-10' : 'bg-light' }}">
            {{ $reply->message }}
          </div>
        </div>
      </div>
      @endforeach

      {{-- Reply form --}}
      @if($ticket->status->value !== 'closed')
      <hr>
      <form method="POST" action="{{ route('tickets.reply', $ticket) }}">
        @csrf
        <div class="mb-2">
          <label class="form-label small fw-semibold">Balas</label>
          <textarea name="message" class="form-control" rows="3" required placeholder="Tulis balasan..."></textarea>
        </div>
        <button class="btn btn-primary btn-sm"><i class="bi bi-send"></i> Kirim Balasan</button>
      </form>
      @endif
    </div>
  </div>
</div>

<div class="col-lg-4">
  <div class="card sn-card mb-3">
    <div class="card-header"><h6 class="mb-0">Info Tiket</h6></div>
    <div class="card-body small">
      <div class="mb-2"><span class="text-muted">Nama:</span> <strong>{{ $ticket->customer_name }}</strong></div>
      @if($ticket->customer_phone)<div class="mb-2"><span class="text-muted">HP:</span> {{ $ticket->customer_phone }}</div>@endif
      @if($ticket->ppp_username)<div class="mb-2"><span class="text-muted">Username:</span> {{ $ticket->ppp_username }}</div>@endif
      <div class="mb-2"><span class="text-muted">Prioritas:</span>
        @php $pb = match($ticket->priority){ 'high'=>'danger','normal'=>'secondary',default=>'light text-dark' }; @endphp
        <span class="badge bg-{{ $pb }}">{{ ucfirst($ticket->priority) }}</span>
      </div>
      <div class="mb-2"><span class="text-muted">Dibuat:</span> {{ $ticket->created_at->format('d/m/Y H:i') }}</div>
      @if($ticket->closed_at)<div class="mb-2"><span class="text-muted">Ditutup:</span> {{ $ticket->closed_at->format('d/m/Y H:i') }}</div>@endif
    </div>
  </div>

  <div class="card sn-card">
    <div class="card-header"><h6 class="mb-0">Ubah Status</h6></div>
    <div class="card-body d-flex flex-wrap gap-2">
      @foreach(['open'=>['Buka Kembali','success'],'in_progress'=>['Sedang Diproses','warning'],'closed'=>['Tutup Tiket','secondary']] as $s => [$label,$col])
        @if($ticket->status->value !== $s)
          <form method="POST" action="{{ route('tickets.status', $ticket) }}">
            @csrf @method('PATCH')
            <input type="hidden" name="status" value="{{ $s }}">
            <button class="btn btn-sm btn-outline-{{ $col }}">{{ $label }}</button>
          </form>
        @endif
      @endforeach
      <form method="POST" action="{{ route('tickets.destroy', $ticket) }}" onsubmit="return confirm('Hapus tiket ini?')">
        @csrf @method('DELETE')
        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
      </form>
    </div>
  </div>
</div>
</div>
@endsection
