@props(['title', 'action' => null, 'actionLabel' => null, 'icon' => 'squares'])
<div {{ $attributes->merge(['class' => 'rounded-[var(--radius-card)] border border-dashed border-slate-300 bg-surface px-6 py-12 text-center']) }}>
    <span class="mx-auto mb-4 grid h-12 w-12 place-items-center rounded-2xl bg-indigo-50 text-indigo-600">
        <x-icon :name="$icon" class="h-6 w-6" />
    </span>
    <p class="font-semibold text-slate-800">{{ $title }}</p>
    @if (trim($slot))
        <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">{{ $slot }}</p>
    @endif
    @if ($action)
        <x-button :href="$action" class="mt-5">{{ $actionLabel }}</x-button>
    @endif
</div>
