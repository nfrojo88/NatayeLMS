<x-layouts.print :title="__('Nataye Academy access codes')" :subtitle="$batch" :back="route('platform.academy.codes.index')">
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        @foreach ($codes as $code)
            <div @class(['rounded-lg border-2 border-dashed p-3 text-center', 'border-slate-400' => ! $code->used_at, 'border-slate-200 opacity-50' => $code->used_at])>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">{{ __('Nataye Academy') }}</p>
                <p class="mt-1 font-mono text-lg font-bold tracking-wider">{{ $code->code }}</p>
                <p class="text-xs text-slate-600">{{ $code->plan->name }} · {{ $code->plan->lengthLabel() }}</p>
                @if ($code->used_at)
                    <p class="text-xs font-semibold text-red-700">{{ __('Used by :name', ['name' => $code->usedBy?->name ?? '—']) }}</p>
                @elseif ($code->expires_on)
                    <p class="text-xs text-slate-500">{{ __('Use before :date', ['date' => $code->expires_on->translatedFormat('M j, Y')]) }}</p>
                @endif
                <p class="mt-1 text-[10px] text-slate-500">{{ __('Sign in, open Nataye Academy → Subscribe, and enter the code.') }}</p>
            </div>
        @endforeach
    </div>
</x-layouts.print>
