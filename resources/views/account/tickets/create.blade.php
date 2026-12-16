@php($title = 'Tiket baru')
@extends('layouts.account')
@section('content')
<form method="POST" action="{{ route('tickets.store') }}" class="card mx-auto max-w-2xl space-y-4 p-6 sm:p-8">
    @csrf
    <div><label class="label">Subjek</label><input class="input" name="subject" value="{{ old('subject') }}" required maxlength="150"></div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">Layanan terkait</label>
            <select class="input" name="service_id">
                <option value="">Tidak ada</option>
                @foreach($services as $s)<option value="{{ $s->id }}" @selected(old('service_id', request('service')) == $s->id)>{{ $s->product->name }} #{{ $s->id }}</option>@endforeach
            </select></div>
        <div><label class="label">Prioritas</label>
            <select class="input" name="priority"><option value="low">Rendah</option><option value="normal" selected>Normal</option><option value="high">Tinggi</option></select></div>
    </div>
    <div><label class="label">Pesan</label><textarea class="input" name="body" rows="7" required maxlength="5000">{{ old('body') }}</textarea></div>
    <button class="btn-primary">Kirim tiket</button>
</form>
@endsection
