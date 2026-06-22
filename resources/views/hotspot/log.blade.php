@extends('layouts.admin')
@section('title', 'Hotspot Log')

@section('content')
@include('partials.status')

<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="text-muted mb-0 small">Log sistem router (hotspot events, terbaru di atas).</p>
  <a href="{{ route('hotspot.log') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-clockwise"></i> Refresh
  </a>
</div>

<div class="card sn-card">
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0" style="font-family:monospace;font-size:.82rem">
      <thead class="table-light">
        <tr>
          <th style="width:160px">Waktu</th>
          <th style="width:120px">Topik</th>
          <th>Pesan</th>
        </tr>
      </thead>
      <tbody>
        @forelse($logs as $log)
          @php
            $topics = $log['topics'] ?? '';
            $msg    = $log['message'] ?? '';
            $time   = $log['time'] ?? '';
            $rowClass = str_contains($topics, 'error') ? 'table-danger'
                      : (str_contains($topics, 'warning') ? 'table-warning'
                      : (str_contains($msg, 'logged in') || str_contains($msg, 'login') ? 'table-success' : ''));
          @endphp
          <tr class="{{ $rowClass }}">
            <td class="text-muted">{{ $time }}</td>
            <td><span class="badge bg-light text-dark border">{{ $topics }}</span></td>
            <td>{{ $msg }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="3" class="text-center text-muted py-4">
              {{ $connected ? 'Tidak ada log.' : 'Router tidak terhubung.' }}
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
