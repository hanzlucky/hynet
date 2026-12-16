@php($title = 'Tiket #'.$ticket->id)
@extends('layouts.account')
@section('content')
<div class="mx-auto max-w-3xl space-y-4">
    <div class="card flex flex-wrap items-center justify-between gap-3 p-5">
        <div><h2 class="font-semibold">{{ $ticket->subject }}</h2>
            <p class="text-sm text-slate-500">{{ $ticket->service ? $ticket->service->product->name.' #'.$ticket->service->id : 'Umum' }} · prioritas {{ $ticket->priority }}</p></div>
        <x-status-badge :status="$ticket->status" :label="$ticket->statusLabel()"/>
    </div>
    @foreach($ticket->messages as $m)
        @php($mine = $m->user_id === auth()->id())
        <div class="card p-5 {{ $mine ? '' : 'border-brand-200 bg-brand-50/50 dark:border-brand-500/30 dark:bg-brand-500/5' }}">
            <p class="text-xs text-slate-500"><span class="font-semibold text-slate-700 dark:text-slate-200">{{ $mine ? 'Anda' : 'Support Hynet' }}</span> · {{ $m->created_at->translatedFormat('d M Y H:i') }}</p>
            <p class="mt-2 whitespace-pre-line text-sm">{{ $m->body }}</p>
        </div>
    @endforeach
    @if($ticket->status !== 'closed')
        <form method="POST" action="{{ route('tickets.reply', $ticket) }}" class="card space-y-3 p-5">
            @csrf
            <textarea class="input" name="body" rows="4" required placeholder="Tulis balasan..."></textarea>
            <button class="btn-primary">Kirim balasan</button>
        </form>
    @endif
</div>
@endsection
