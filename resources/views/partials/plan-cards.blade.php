{{-- $product dengan relasi activePlans --}}
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach($product->activePlans as $plan)
        @php($best = $plan->duration_months === 12)
        <div class="card relative flex flex-col p-6 {{ $best ? 'ring-2 ring-brand-500' : '' }}">
            @if($best)<span class="badge-blue absolute -top-3 left-6 bg-white dark:bg-slate-900">Paling hemat</span>@endif
            <p class="text-sm font-medium text-slate-500">{{ $plan->durationLabel() }}</p>
            <p class="mt-2 text-3xl font-bold text-slate-900 dark:text-white"><x-rupiah :value="$plan->price"/></p>
            <p class="mt-1 text-sm text-slate-500"><x-rupiah :value="$plan->monthlyPrice()"/>/bulan
                @if($plan->savingPercent())<span class="ml-1 font-semibold text-emerald-600">hemat {{ $plan->savingPercent() }}%</span>@endif
            </p>
            @if($plan->specs)
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach($plan->specs as $k => $v)
                        <li class="flex gap-2"><x-ui-icon name="check" class="h-4 w-4 shrink-0 text-brand-600"/> <span>{{ is_string($k) ? $k.': ' : '' }}{{ $v }}</span></li>
                    @endforeach
                </ul>
            @endif
            <a href="{{ route('order.create', $plan) }}" class="{{ $best ? 'btn-primary' : 'btn-secondary' }} mt-6">Pilih paket</a>
        </div>
    @endforeach
</div>
