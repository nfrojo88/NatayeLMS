{{-- A number with a label. $label, $value, optional $hint and $href. --}}
@php($inner = '<p class="text-xs font-medium uppercase tracking-wide text-slate-500">'.e($label).'</p><p class="mt-1 text-2xl font-bold tabular-nums text-slate-900">'.e($value).'</p>'.(isset($hint) && $hint !== null ? '<p class="mt-0.5 text-xs text-slate-500">'.e($hint).'</p>' : ''))
@if (isset($href))
    <a href="{{ $href }}" class="card block p-4 hover:border-indigo-300">{!! $inner !!}</a>
@else
    <div class="card p-4">{!! $inner !!}</div>
@endif
