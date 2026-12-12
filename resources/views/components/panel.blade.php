@props(['title' => null, 'description' => null])
<section {{ $attributes->merge(['class' => 'rounded-[var(--radius-card)] border border-slate-200 bg-surface p-5 shadow-[var(--shadow-card)] sm:p-6']) }}>
    @if ($title || isset($actions))
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                @if ($title)
                    <h2 class="font-semibold text-slate-900">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="mt-0.5 text-sm text-slate-500">{{ $description }}</p>
                @endif
            </div>
            {{ $actions ?? '' }}
        </div>
    @endif
    {{ $slot }}
</section>
