@php($title = 'Layanan Saya')
@extends('layouts.account')
@section('content')
<div class="card overflow-x-auto">
    <table class="table-x">
        <thead><tr><th>Layanan</th><th>Paket</th><th>Status</th><th>Provisioning</th><th>Berakhir</th><th></th></tr></thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
        @forelse($services as $s)
            <tr>
                <td><p class="font-medium text-slate-900 dark:text-white">{{ $s->product->name }}</p><p class="text-xs text-slate-500">#{{ $s->id }} {{ $s->username }}</p></td>
                <td>{{ $s->plan?->durationLabel() }}</td>
                <td><x-status-badge :status="$s->status" :label="$s->statusLabel()"/></td>
                <td><x-status-badge :status="$s->provisioning_status"/></td>
                <td>{{ $s->expires_at?->translatedFormat('d M Y') ?? '-' }}</td>
                <td class="text-right"><a href="{{ route('services.show', $s) }}" class="btn-secondary !py-1.5">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-12 text-center text-slate-500">Belum ada layanan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $services->links() }}</div>
@endsection
