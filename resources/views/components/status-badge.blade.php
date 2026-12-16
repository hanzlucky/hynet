@props(['status', 'label' => null])
@php
$map = [
    'active' => 'badge-green', 'paid' => 'badge-green', 'done' => 'badge-green', 'answered' => 'badge-green',
    'pending' => 'badge-yellow', 'provisioning' => 'badge-blue', 'unpaid' => 'badge-yellow', 'queued' => 'badge-blue', 'manual' => 'badge-blue', 'open' => 'badge-blue', 'customer_reply' => 'badge-yellow',
    'suspended' => 'badge-red', 'failed' => 'badge-red', 'error' => 'badge-red', 'expired' => 'badge-gray', 'cancelled' => 'badge-gray', 'terminated' => 'badge-gray', 'closed' => 'badge-gray', 'refunded' => 'badge-gray',
];
@endphp
<span class="{{ $map[$status] ?? 'badge-gray' }}">{{ $label ?? ucfirst($status) }}</span>
