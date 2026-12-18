<x-layouts.app :title="__('Cover for :name', ['name' => $absence->membership->user->name])"
    :subtitle="($absence->starts_on->isSameDay($absence->ends_on) ? $absence->starts_on->translatedFormat('l, M j, Y') : $absence->starts_on->translatedFormat('M j').' – '.$absence->ends_on->translatedFormat('M j, Y')).' · '.$absence->reason->label()">
    <div class="mb-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-600">
        <a href="{{ route('school.cover.index') }}" class="text-indigo-700 hover:underline">← {{ __('Cover lessons') }}</a>
        @if ($absence->note)<span>{{ $absence->note }}</span>@endif
        @if ($absence->recordedBy?->user)<span>{{ __('Recorded by :name', ['name' => $absence->recordedBy->user->name]) }}</span>@endif
    </div>

    @error('cover') <p class="mb-4 rounded-xl bg-red-50 px-4 py-2 text-sm text-red-700">{{ $message }}</p> @enderror

    @if ($periods->isEmpty())
        <x-empty-state icon="calendar" :title="__('No periods missed')">{{ __('This teacher has no timetabled periods on these days, or the school is closed.') }}</x-empty-state>
    @else
        <form method="POST" action="{{ route('school.cover.update', $absence) }}">
            @csrf
            @method('PUT')
            <x-panel :title="trans_choice('{1} :count period missed|[2,*] :count periods missed', $periods->count())">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-slate-600">
                            <tr>
                                <th class="px-4 py-2">{{ __('Day') }}</th>
                                <th class="px-4 py-2">{{ __('Time') }}</th>
                                <th class="px-4 py-2">{{ __('Class') }}</th>
                                <th class="px-4 py-2">{{ __('Cover teacher') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($periods as $p)
                                @php($chosen = old('cover.'.$p['key'], $p['cover']?->cover_membership_id))
                                <tr @class(['bg-amber-50/50' => $p['cover'] === null, 'text-slate-400' => $p['date']->toDateString() < $today->toDateString()])>
                                    <td class="whitespace-nowrap px-4 py-2">{{ $p['date']->translatedFormat('D, M j') }}</td>
                                    <td class="whitespace-nowrap px-4 py-2 tabular-nums">{{ $p['entry']->timeRange() }}</td>
                                    <td class="px-4 py-2">{{ $p['entry']->subject->name }} · {{ $p['entry']->section->label() }}@if ($p['entry']->room) <span class="text-xs text-slate-500">· {{ __('Room :room', ['room' => $p['entry']->room]) }}</span>@endif</td>
                                    <td class="px-4 py-2">
                                        <select name="cover[{{ $p['key'] }}]" class="input w-80 py-1.5 pr-8 text-sm" aria-label="{{ __('Cover teacher for :class on :day', ['class' => $p['entry']->subject->name.' · '.$p['entry']->section->label(), 'day' => $p['date']->translatedFormat('D M j').' '.$p['entry']->timeRange()]) }}">
                                            <option value="">{{ __('No cover yet') }}</option>
                                            @if ($p['cover'] && ! $free[$p['key']]->contains('id', $p['cover']->cover_membership_id))
                                                <option value="{{ $p['cover']->cover_membership_id }}" selected>{{ $p['cover']->coverTeacher?->user?->name }}</option>
                                            @endif
                                            @foreach ($free[$p['key']] as $teacher)
                                                <option value="{{ $teacher->id }}" @selected((int) $chosen === $teacher->id)>{{ $teacher->user->name }}@if ($teacher->covers_that_day > 0) ({{ trans_choice('{1} :count cover that day|[2,*] :count covers that day', $teacher->covers_that_day) }})@endif</option>
                                            @endforeach
                                        </select>
                                        @if ($free[$p['key']]->isEmpty() && ! $p['cover'])
                                            <span class="mt-1 block text-xs text-amber-800">{{ __('No teacher is free at this time.') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 text-xs text-slate-500">{{ __('Only teachers with no class of their own and no other cover at that time are listed, those with the fewest covers that day first.') }}</p>
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <x-button>{{ __('Save cover') }}</x-button>
                    <a href="{{ route('school.cover.sheet', ['date' => $periods->first()['date']->toDateString()]) }}" class="text-sm text-indigo-700 hover:underline">{{ __('Print the cover sheet') }}</a>
                </div>
            </x-panel>
        </form>
    @endif

    <form method="POST" action="{{ route('school.cover.destroy', $absence) }}" class="mt-6" data-confirm="{{ __('Remove this absence and all its cover? Cover teachers are not told.') }}">
        @csrf
        @method('DELETE')
        <button class="text-sm text-red-700 hover:underline">{{ __('Remove this absence') }}</button>
    </form>
</x-layouts.app>
