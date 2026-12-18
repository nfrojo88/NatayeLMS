{{-- A number with a label. $label, $value, optional $hint. --}}
<div class="card p-4">
    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p>
    <p class="mt-1 text-2xl font-bold text-slate-900">{{ $value }}</p>
    @isset($hint) <p class="mt-0.5 text-xs text-slate-500">{{ $hint }}</p> @endisset
</div>
