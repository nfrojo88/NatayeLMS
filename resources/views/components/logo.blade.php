@props(['tone' => 'gradient'])
{{-- Mark and wordmark side by side. tone: gradient (light backgrounds) | white (navy backgrounds). --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <x-logo-mark :tone="$tone" class="h-9 w-9 shrink-0" />
    <span class="leading-none">
        <span class="block text-lg font-extrabold tracking-tight {{ $tone === 'white' ? 'text-white' : 'text-slate-900' }}">Nataye</span>
        <span class="mt-1 block text-[10px] font-semibold uppercase tracking-[0.18em] {{ $tone === 'white' ? 'text-[#9FB6DA]' : 'text-slate-500' }}">{{ __('Learning platform') }}</span>
    </span>
</span>
