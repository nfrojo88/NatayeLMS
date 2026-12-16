<x-layouts.app :title="__('Data checks')" :subtitle="__('Gaps in the school\'s records that stop people from using Nataye. Fix them before the term starts, then check again.')">
    @if ($open === 0)
        <x-empty-state icon="check-badge" :title="__('Everything checked is in order')">{{ __('No gaps found in the records you manage.') }}</x-empty-state>
    @else
        <p class="mb-4 text-sm text-slate-600" role="status">{{ trans_choice(':count check needs attention.|:count checks need attention.', $open, ['count' => $open]) }}</p>
    @endif

    <div class="mt-4 space-y-4">
        @foreach (collect($checks)->sortByDesc(fn ($c) => $c['count'] > 0) as $check)
            <section class="card p-5" aria-labelledby="check-{{ $check['key'] }}">
                <div class="flex items-start gap-3">
                    <span @class([
                        'mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-full',
                        'bg-amber-100 text-amber-700' => $check['count'] > 0,
                        'bg-green-100 text-green-700' => $check['count'] === 0,
                    ])>
                        <x-icon :name="$check['count'] > 0 ? 'bell' : 'check-badge'" class="h-4 w-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 id="check-{{ $check['key'] }}" class="flex flex-wrap items-center gap-2 font-semibold">
                            {{ $check['title'] }}
                            @if ($check['count'] > 0)
                                <x-badge color="amber">{{ $check['count'] }}</x-badge>
                            @else
                                <x-badge color="green">{{ __('OK') }}</x-badge>
                            @endif
                        </h2>
                        <p class="mt-0.5 text-sm text-slate-500">{{ $check['help'] }}</p>

                        @if ($check['items']->isNotEmpty())
                            <ul class="mt-3 divide-y divide-slate-100 rounded-xl border border-slate-200 text-sm">
                                @foreach ($check['items'] as $item)
                                    <li>
                                        @if ($item['url'])
                                            <a href="{{ $item['url'] }}" class="flex items-center justify-between gap-3 px-3 py-2 hover:bg-slate-50">
                                                <span>{{ $item['label'] }}</span>
                                                <span class="shrink-0 text-xs font-medium text-indigo-700">{{ __('Fix') }} →</span>
                                            </a>
                                        @else
                                            <span class="block px-3 py-2">{{ $item['label'] }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            @if ($check['count'] > $check['items']->count())
                                <p class="mt-2 text-xs text-slate-500">{{ __('Showing the first :count.', ['count' => $check['items']->count()]) }}</p>
                            @endif
                        @endif

                        @if ($check['more'])
                            <a href="{{ $check['more'] }}" class="mt-3 inline-block text-sm font-medium text-indigo-700 hover:underline">{{ __('Open the list') }} →</a>
                        @endif
                    </div>
                </div>
            </section>
        @endforeach
    </div>
</x-layouts.app>
