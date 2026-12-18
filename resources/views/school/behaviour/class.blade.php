<x-layouts.app :title="__('Behaviour notes · :class', ['class' => $offering->subject->name.' · '.$offering->section->label()])" :subtitle="__('Praise and concerns for the students of this class. The homeroom teacher sees them when choosing the conduct grade.')">
    <p class="mb-4 text-sm"><a href="{{ route('school.classes.show', $offering) }}" class="text-indigo-700 hover:underline">← {{ $offering->subject->name }} · {{ $offering->section->label() }}</a></p>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-panel :title="__('Add a note')" class="lg:col-span-1">
            @include('school.behaviour._form', ['action' => route('school.classes.behaviour.store', $offering), 'students' => $students])
        </x-panel>

        <div class="space-y-6 lg:col-span-2">
            <x-panel :title="$term ? __('Students this term (:term)', ['term' => $term->name]) : __('Students')">
                @if ($students->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('No students in this class yet.') }}</p>
                @else
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach ($students as $student)
                            @php($c = $counts->get($student->id))
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <a href="{{ route('school.students.behaviour', $student) }}" class="font-medium text-indigo-700 hover:underline">{{ $student->fullName() }}</a>
                                <span class="flex gap-2">
                                    @if ($c && $c['praise'] > 0)<x-badge color="green">{{ trans_choice(':count praise|:count praise', $c['praise'], ['count' => $c['praise']]) }}</x-badge>@endif
                                    @if ($c && $c['concern'] > 0)<x-badge color="amber">{{ trans_choice(':count concern|:count concerns', $c['concern'], ['count' => $c['concern']]) }}</x-badge>@endif
                                    <a href="{{ route('school.classes.behaviour', [$offering, 'student' => $student->id]) }}" class="text-xs text-slate-600 hover:underline">{{ __('Add a note') }}</a>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>

            <section class="space-y-3">
                <h2 class="text-sm font-semibold text-slate-700">{{ __('Notes written in this class') }}</h2>
                @forelse ($notes as $note)
                    @include('school.behaviour._note', ['note' => $note, 'showStudent' => true])
                @empty
                    <p class="text-sm text-slate-500">{{ __('No notes written in this class yet.') }}</p>
                @endforelse
            </section>
        </div>
    </div>
</x-layouts.app>
