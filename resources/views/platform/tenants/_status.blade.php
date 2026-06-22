@php
$status = $status instanceof \App\Enums\TenantStatus ? $status->value : $status;
$map = [
    'active'    => ['success', 'Aktif'],
    'trial'     => ['warning text-dark', 'Trial'],
    'suspended' => ['danger', 'Suspended'],
];
[$cls, $label] = $map[$status] ?? ['secondary', $status];
@endphp
<span class="badge bg-{{ $cls }}">{{ $label }}</span>
