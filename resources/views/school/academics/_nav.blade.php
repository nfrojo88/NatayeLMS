<nav class="mb-6 flex flex-wrap gap-2 text-sm">
    @foreach ([
        ['school.academics.years.index', 'school.academics.years.*', __('Academic years')],
        ['school.academics.structure', 'school.academics.structure', __('Levels & grades')],
        ['school.academics.subjects.index', 'school.academics.subjects.*', __('Subjects')],
    ] as [$route, $pattern, $label])
        <a href="{{ route($route) }}"
           class="rounded-xl px-3 py-1.5 {{ request()->routeIs($pattern) ? 'bg-indigo-600 text-white' : 'border border-slate-200 bg-surface hover:border-indigo-400' }}">{{ $label }}</a>
    @endforeach
</nav>
