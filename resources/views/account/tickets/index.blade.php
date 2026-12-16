@php($title = 'Tiket Support')
@extends('layouts.account')
@section('content')
<div class="mb-4 flex justify-end"><a href="{{ route('tickets.create') }}" class="btn-primary">+ Tiket baru</a></div>
<div class="card overflow-x-auto">
    <table class="table-x">
        <thead><tr><th>#</th><th>Subjek</th><th>Prioritas</th><th>Status</th><th>Diperbarui</th></tr></thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
        @forelse($tickets as $t)
            <tr class="cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/50" onclick="location='{{ route('tickets.show', $t) }}'">
                <td>{{ $t->id }}</td>
                <td class="font-medium text-slate-900 dark:text-white">{{ $t->subject }}</td>
                <td>{{ ucfirst($t->priority) }}</td>
                <td><x-status-badge :status="$t->status" :label="$t->statusLabel()"/></td>
                <td>{{ $t->updated_at->diffForHumans() }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="py-12 text-center text-slate-500">Belum ada tiket.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $tickets->links() }}</div>
@endsection
