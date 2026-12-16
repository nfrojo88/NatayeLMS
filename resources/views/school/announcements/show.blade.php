<x-layouts.app :title="$announcement->title">
    <p class="mb-4 text-sm"><a href="{{ route('school.announcements.index') }}" class="text-indigo-700 hover:underline">← {{ __('Announcements') }}</a></p>
    <x-panel class="max-w-3xl">
        <p class="mb-4 text-xs text-slate-500">
            {{ $currentSchool->local($announcement->published_at, 'l, F j, Y H:i') ?: __('Not published') }}
            · {{ $announcement->createdBy?->name ?? '—' }}
            · {{ $announcement->audience_type->label() }}@if ($offerings->isNotEmpty()): {{ $offerings->join(', ') }}@endif
            @if ($announcement->expires_at) · {{ __('until :date', ['date' => $currentSchool->local($announcement->expires_at, 'M j, Y H:i')]) }} @endif
        </p>
        <div class="whitespace-pre-line text-slate-800">{{ $announcement->body }}</div>
        @unless ($canManage)
            <p class="mt-6 text-xs text-slate-500">{{ __('The school can see that you have opened this announcement.') }}</p>
        @endunless
    </x-panel>

    @if ($receipts)
        @php
            $groupLabels = ['parents' => __('Parents'), 'students' => __('Students'), 'staff' => __('Staff')];
            $percent = fn ($read, $total) => $total > 0 ? (int) round($read / $total * 100) : 0;
        @endphp
        <x-panel class="mt-6 max-w-3xl" :title="__('Who has read it')"
                 :description="__('Counted the first time someone opens the announcement, on the website or in the app.')">
            @if ($receipts['total'] === 0)
                <p class="text-sm text-slate-600">{{ __('Nobody with an account is in this audience yet.') }}</p>
            @else
                <p class="text-sm text-slate-700">
                    <span class="text-2xl font-semibold tabular-nums text-slate-900">{{ $receipts['read'] }}</span>
                    {{ __('of :total have read it (:percent%)', ['total' => $receipts['total'], 'percent' => $percent($receipts['read'], $receipts['total'])]) }}
                </p>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100" role="presentation">
                    <div class="h-full rounded-full bg-brand-gradient" style="width: {{ $percent($receipts['read'], $receipts['total']) }}%"></div>
                </div>

                <dl class="mt-5 grid gap-3 sm:grid-cols-3">
                    @foreach ($receipts['groups'] as $group => $counts)
                        <div class="rounded-xl border border-slate-200 p-3">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $groupLabels[$group] }}</dt>
                            <dd class="mt-1 text-sm text-slate-700"><span class="text-lg font-semibold tabular-nums text-slate-900">{{ $counts['read'] }}</span> / {{ $counts['total'] }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if ($receipts['unreadCount'] > 0)
                    <h3 class="mt-6 font-semibold">{{ __('Not read yet') }} <span class="font-normal text-slate-500">({{ $receipts['unreadCount'] }})</span></h3>
                    <ul class="mt-2 divide-y divide-slate-100 text-sm">
                        @foreach ($receipts['unread'] as $person)
                            <li class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-0.5 py-2">
                                <span class="font-medium text-slate-800">{{ $person['name'] }}</span>
                                <span class="text-slate-500">{{ $groupLabels[$person['group']] }}@if ($person['detail']) · {{ $person['detail'] }}@endif</span>
                            </li>
                        @endforeach
                    </ul>
                    @if ($receipts['unreadCount'] > $receipts['unread']->count())
                        <p class="mt-2 text-xs text-slate-500">{{ __('Showing the first :count.', ['count' => $receipts['unread']->count()]) }}</p>
                    @endif
                @endif
            @endif
            <p class="mt-4 text-xs text-slate-500">{{ __('Parents without a portal account are not counted: reach them by phone or a letter home.') }}</p>
        </x-panel>
    @endif

    @if ($canManage)
        <div class="mt-6 flex items-center gap-4 text-sm">
            <x-badge :color="$announcement->status->color()">{{ $announcement->status->label() }}</x-badge>
            @if ($announcement->status->value === 'draft')
                <a href="{{ route('school.announcements.edit', $announcement) }}" class="text-indigo-700 hover:underline">{{ __('Edit draft') }}</a>
            @endif
            @if ($announcement->status->value !== 'archived')
                <form method="POST" action="{{ route('school.announcements.archive', $announcement) }}" data-confirm="{{ __('Archive this announcement? It will no longer be shown.') }}">
                    @csrf
                    <button class="text-red-700 hover:underline">{{ __('Archive') }}</button>
                </form>
            @endif
        </div>
    @endif
</x-layouts.app>
