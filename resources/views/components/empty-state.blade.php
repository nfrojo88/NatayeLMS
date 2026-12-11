@props(['title', 'action' => null, 'actionLabel' => null])
<div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
    <p class="font-medium text-slate-800">{{ $title }}</p>
    @if (trim($slot))
        <p class="mt-1 text-sm text-slate-500">{{ $slot }}</p>
    @endif
    @if ($action)
        <a href="{{ $action }}" class="mt-4 inline-block rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">{{ $actionLabel }}</a>
    @endif
</div>
