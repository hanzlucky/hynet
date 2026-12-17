@php($title = 'Invoice & Pembayaran')
@extends('layouts.account')
@section('content')
<div class="card overflow-x-auto">
    <table class="table-x">
        <thead><tr><th>Nomor</th><th>Layanan</th><th>Jenis</th><th>Total</th><th>Status</th><th>Tanggal</th><th></th></tr></thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
        @forelse($invoices as $inv)
            <tr>
                <td class="font-mono text-slate-900 dark:text-white">{{ $inv->number }}</td>
                <td>{{ $inv->plan->product->name }} · {{ $inv->plan->durationLabel() }}</td>
                <td>{{ ['renew' => 'Perpanjangan', 'addon' => 'Port tambahan'][$inv->type] ?? 'Baru' }}</td>
                <td><x-rupiah :value="$inv->total"/></td>
                <td><x-status-badge :status="$inv->status" :label="$inv->statusLabel()"/></td>
                <td>{{ $inv->created_at->translatedFormat('d M Y H:i') }}</td>
                <td class="text-right"><a href="{{ route('invoices.show', $inv) }}" class="btn-secondary !py-1.5">Lihat</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="py-12 text-center text-slate-500">Belum ada invoice.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $invoices->links() }}</div>
@endsection
