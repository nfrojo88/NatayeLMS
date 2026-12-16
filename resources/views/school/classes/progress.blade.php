<x-layouts.app :title="__('Student progress · :class', ['class' => $offering->subject->name.' · '.$offering->section->label()])" :subtitle="__('Which published lessons each student has opened or finished online. Lessons taught in the classroom are not counted.')">
    <p class="mb-4 text-sm"><a href="{{ route('school.classes.show', $offering) }}" class="text-indigo-700 hover:underline">← {{ $offering->subject->name }} · {{ $offering->section->label() }}</a></p>

    @if ($course === null)
        <x-empty-state icon="book" :title="__('No course yet')">{{ __('Set up a course for this class to follow its students\' progress.') }}</x-empty-state>
    @elseif ($lessons->isEmpty())
        <x-empty-state icon="book" :title="__('No published lessons yet')">{{ __('Students see lessons once the course, its unit and the lesson are published.') }}</x-empty-state>
    @elseif ($rows->isEmpty())
        <x-empty-state icon="users" :title="__('No students in this course yet')">{{ __('Students of the section are added to the course when it is set up or when they enrol.') }}</x-empty-state>
    @else
        @php($finished = $rows->where('percent', 100)->count())
        @php($notStarted = $rows->filter(fn ($r) => $r['completed'] === 0 && $r['started'] === 0)->count())
        <div class="mb-5 grid gap-3 sm:grid-cols-3">
            <div class="card p-4"><p class="text-xs uppercase tracking-wide text-slate-500">{{ __('Average') }}</p><p class="mt-1 text-2xl font-semibold tabular-nums">{{ (int) round($rows->avg('percent')) }}%</p></div>
            <div class="card p-4"><p class="text-xs uppercase tracking-wide text-slate-500">{{ __('Finished every lesson') }}</p><p class="mt-1 text-2xl font-semibold tabular-nums">{{ $finished }} / {{ $rows->count() }}</p></div>
            <div class="card p-4"><p class="text-xs uppercase tracking-wide text-slate-500">{{ __('Not started') }}</p><p @class(['mt-1 text-2xl font-semibold tabular-nums', 'text-amber-700' => $notStarted > 0])>{{ $notStarted }}</p></div>
        </div>

        <div class="card overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="sticky left-0 bg-slate-50 px-4 py-2 text-left">{{ __('Student') }}</th>
                        <th class="px-3 py-2 text-right">{{ __('Done') }}</th>
                        @foreach ($lessons as $i => $lesson)
                            <th class="px-1.5 py-2 text-center font-medium tabular-nums" title="{{ $lesson->title }}" scope="col">
                                <span aria-hidden="true">{{ $i + 1 }}</span><span class="sr-only">{{ $lesson->title }}</span>
                            </th>
                        @endforeach
                        <th class="px-4 py-2 text-left">{{ __('Last opened') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($rows as $row)
                        <tr>
                            <th scope="row" class="sticky left-0 whitespace-nowrap bg-surface px-4 py-2 text-left font-medium">{{ $row['student']->fullName() }}</th>
                            <td class="px-3 py-2 text-right tabular-nums">
                                <span @class(['font-semibold', 'text-green-700' => $row['percent'] === 100, 'text-amber-700' => $row['percent'] === 0])>{{ $row['percent'] }}%</span>
                            </td>
                            @foreach ($lessons as $lesson)
                                @php($cell = $cells->get($row['student']->id.'-'.$lesson->id))
                                <td class="px-1.5 py-2 text-center">
                                    @if ($cell?->isCompleted())
                                        <span class="inline-grid h-6 w-6 place-items-center rounded-full bg-green-100 text-green-700" title="{{ __('Finished') }}">✓<span class="sr-only">{{ __('Finished') }}</span></span>
                                    @elseif ($cell)
                                        <span class="inline-grid h-6 w-6 place-items-center rounded-full bg-amber-100 text-amber-700" title="{{ __('Opened') }}">•<span class="sr-only">{{ __('Opened') }}</span></span>
                                    @else
                                        <span class="inline-grid h-6 w-6 place-items-center rounded-full bg-slate-100 text-slate-400" title="{{ __('Not opened') }}">–<span class="sr-only">{{ __('Not opened') }}</span></span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="whitespace-nowrap px-4 py-2 text-slate-500">{{ $row['last'] ? $school->local($row['last'], 'M j, H:i') : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-panel :title="__('Lessons')" class="mt-6">
            <ol class="divide-y divide-slate-100 text-sm">
                @foreach ($lessons as $i => $lesson)
                    <li class="flex items-center gap-3 py-2">
                        <span class="w-6 shrink-0 text-right tabular-nums text-slate-500">{{ $i + 1 }}</span>
                        <span class="min-w-0 flex-1">{{ $lesson->title }} <span class="text-xs text-slate-500">· {{ $lesson->module->title }}</span></span>
                        <span class="shrink-0 tabular-nums text-slate-600">{{ trans_choice(':count of :total finished|:count of :total finished', $perLesson[$lesson->id], ['count' => $perLesson[$lesson->id], 'total' => $rows->count()]) }}</span>
                    </li>
                @endforeach
            </ol>
        </x-panel>
    @endif
</x-layouts.app>
