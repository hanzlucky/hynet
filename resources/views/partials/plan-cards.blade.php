{{-- $product dengan relasi activePlans --}}
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach($product->activePlans as $plan)
        @php($best = $plan->badge === 'Paling hemat')
        <div class="card relative flex flex-col p-6 transition hover:-translate-y-0.5 hover:shadow-lg {{ $best ? 'ring-2 ring-brand-500' : '' }}">
            @if($plan->badge)
                <span class="absolute -top-3 left-6 rounded-full px-3 py-0.5 text-xs font-semibold {{ $best ? 'bg-brand-600 text-white' : 'bg-amber-400 text-amber-950' }}">{{ $plan->badge }}</span>
            @endif
            <p class="text-sm font-medium text-slate-500">{{ $plan->durationLabel() }}</p>
            @if($plan->original_price)
                <p class="mt-2 text-sm text-slate-400 line-through"><x-rupiah :value="$plan->original_price"/></p>
            @endif
            <p class="{{ $plan->original_price ? '' : 'mt-2' }} text-3xl font-bold text-slate-900 dark:text-white"><x-rupiah :value="$plan->price"/></p>
            <p class="mt-1 text-sm text-slate-500">
                @if($plan->duration_months > 1)setara <x-rupiah :value="$plan->monthlyPrice()"/>/bulan @else per bulan @endif
                @if($plan->savingPercent())<span class="ml-1 rounded bg-emerald-50 px-1.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">hemat {{ $plan->savingPercent() }}%</span>@endif
            </p>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach($plan->specs ?? [] as $k => $v)
                    <li class="flex gap-2"><x-ui-icon name="check" class="h-4 w-4 shrink-0 text-brand-600"/> <span>{{ is_string($k) ? $k.': ' : '' }}{{ $v }}</span></li>
                @endforeach
                @foreach($product->highlights() as $h)
                    <li class="flex gap-2"><x-ui-icon name="check" class="h-4 w-4 shrink-0 text-brand-600"/> <span>{{ $h }}</span></li>
                @endforeach
            </ul>
            <a href="{{ route('order.create', $plan) }}" class="{{ $best ? 'btn-primary' : 'btn-secondary' }} mt-auto pt-2.5 !mt-6">Pilih paket</a>
        </div>
    @endforeach
</div>
@if(($trial = $product->trialPlan()) && ! $product->trialUsedBy(auth()->user()))
    <div class="mt-6 flex flex-col items-start justify-between gap-4 rounded-2xl border border-dashed border-brand-300 bg-brand-50/60 p-5 sm:flex-row sm:items-center dark:border-brand-500/40 dark:bg-brand-500/5">
        <div>
            <p class="font-semibold text-slate-900 dark:text-white">Coba gratis {{ $trial->duration_days }} hari</p>
            <p class="text-sm text-slate-600 dark:text-slate-400">Tanpa bayar, tanpa kartu. Satu kali per akun, cukup daftar dan lengkapi nomor WhatsApp.</p>
        </div>
        <a href="{{ route('order.create', $trial) }}" class="btn-primary shrink-0">Mulai trial gratis</a>
    </div>
@endif
