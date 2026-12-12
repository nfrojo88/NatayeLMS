@php
    $groups = [
        'students' => [__('Students'), 'academic-cap', route('school.students.index', ['q' => $term])],
        'guardians' => [__('Guardians'), 'user-group', route('school.guardians.index', ['q' => $term])],
        'staff' => [__('Staff'), 'briefcase', null],
        'classes' => [__('Classes'), 'book', null],
        'sections' => [__('Sections'), 'squares', null],
    ];
@endphp
<x-layouts.app :title="__('Search')">
    <form method="GET" action="{{ route('search') }}" role="search" class="mb-6 flex gap-2">
        <label for="search-page-q" class="sr-only">{{ __('Search') }}</label>
        <div class="relative flex-1">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
            <input id="search-page-q" type="search" name="q" value="{{ $term }}" maxlength="100" autofocus autocomplete="off"
                   placeholder="{{ __('Name, admission number, phone, class…') }}" class="input pl-10">
        </div>
        <x-button>{{ __('Search') }}</x-button>
    </form>

    @if ($term === '')
        <x-empty-state icon="search" :title="__('Search the school')">{{ __('Find students, guardians, staff, classes and sections in one place. Press / on any page to jump here.') }}</x-empty-state>
    @elseif ($tooShort)
        <x-empty-state icon="search" :title="__('Type at least 2 characters')" />
    @elseif ($total === 0)
        <x-empty-state icon="search" :title="__('Nothing found for “:term”', ['term' => $term])">{{ __('Check the spelling, or try part of a name or number.') }}</x-empty-state>
    @else
        <p class="mb-4 text-sm text-slate-500" role="status">{{ trans_choice(':count result for “:term”|:count results for “:term”', $total, ['count' => $total, 'term' => $term]) }}</p>
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($results as $group => $items)
                @continue($items->isEmpty())
                @php [$label, $icon, $more] = $groups[$group]; @endphp
                <section class="card p-0" aria-labelledby="search-{{ $group }}">
                    <header class="flex items-center gap-2 border-b border-slate-200 px-5 py-3">
                        <x-icon :name="$icon" class="h-5 w-5 text-indigo-600" />
                        <h2 id="search-{{ $group }}" class="font-semibold">{{ $label }}</h2>
                        <span class="text-sm text-slate-500">{{ $items->count() }}</span>
                        @if ($more && $items->count() >= \App\Domains\Search\QuickSearch::LIMIT)
                            <a href="{{ $more }}" class="ml-auto text-sm font-medium text-indigo-700 hover:underline">{{ __('See all') }}</a>
                        @endif
                    </header>
                    <ul class="divide-y divide-slate-100">
                        @foreach ($items as $item)
                            <li>
                                <a href="{{ $item['url'] }}" class="flex items-center gap-3 px-5 py-3 hover:bg-slate-50">
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-medium text-slate-900">{{ $item['title'] }}</span>
                                        @if ($item['detail'])
                                            <span class="block truncate text-sm text-slate-500">{{ $item['detail'] }}</span>
                                        @endif
                                    </span>
                                    <x-icon name="arrow-right" class="h-4 w-4 shrink-0 text-slate-400" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif
</x-layouts.app>
