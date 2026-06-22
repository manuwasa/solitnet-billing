@if (session('ok'))
    <div class="alert alert-success py-2">{{ session('ok') }}</div>
@endif
@if (session('err'))
    <div class="alert alert-danger py-2">{{ session('err') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
@endif
@isset($connected)
    @unless($connected)
        <div class="alert alert-warning py-2">
            <i class="bi bi-exclamation-triangle"></i>
            Router <strong>{{ optional($router ?? null)->session_name ?? '—' }}</strong> tidak terhubung.
            Data tidak dapat ditampilkan. Periksa koneksi di menu <a href="{{ route('routers.index') }}">Router</a>.
        </div>
    @endunless
@endisset
