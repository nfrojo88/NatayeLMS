@php
    // A small line of marks over time (0–100%), with the class average dashed.
    // The scale follows the marks (at least 30 points high) so changes are visible.
    $w = 120; $h = 34; $pad = 4;
    $n = $marks->count();
    $values = $marks->pluck('percent')->merge($marks->pluck('classPercent')->filter(fn ($v) => $v !== null));
    $lo = max(0, $values->min() - 5); $hi = min(100, $values->max() + 5);
    if ($hi - $lo < 30) { $mid = ($hi + $lo) / 2; $lo = max(0, $mid - 15); $hi = min(100, $lo + 30); $lo = $hi - 30; }
    $x = fn ($i) => $n > 1 ? $pad + $i * ($w - 2 * $pad) / ($n - 1) : $w / 2;
    $y = fn ($p) => $h - $pad - (max($lo, min($hi, $p)) - $lo) * ($h - 2 * $pad) / max(1, $hi - $lo);
    $mine = $marks->values()->map(fn ($m, $i) => round($x($i), 1).','.round($y($m['percent']), 1))->implode(' ');
    $class = $marks->values()->filter(fn ($m) => $m['classPercent'] !== null)->map(fn ($m, $i) => round($x($i), 1).','.round($y($m['classPercent']), 1))->implode(' ');
@endphp
<svg viewBox="0 0 {{ $w }} {{ $h }}" width="{{ $w }}" height="{{ $h }}" role="img" aria-label="{{ __('Marks over time: :list', ['list' => $marks->map(fn ($m) => $m['percent'].'%')->implode(', ')]) }}" class="overflow-visible">
    @if ($passMark > $lo && $passMark < $hi)
        <line x1="0" x2="{{ $w }}" y1="{{ $y($passMark) }}" y2="{{ $y($passMark) }}" stroke="currentColor" class="text-red-200" stroke-width="1" />
    @endif
    @if ($n > 1 && $class !== '')
        <polyline points="{{ $class }}" fill="none" stroke="currentColor" class="text-slate-400" stroke-width="1.5" stroke-dasharray="3 3" />
    @endif
    @if ($n > 1)
        <polyline points="{{ $mine }}" fill="none" stroke="currentColor" class="text-indigo-600" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />
    @endif
    @foreach ($marks->values() as $i => $m)
        <circle cx="{{ round($x($i), 1) }}" cy="{{ round($y($m['percent']), 1) }}" r="2.5" fill="currentColor" class="text-indigo-600" />
    @endforeach
</svg>
