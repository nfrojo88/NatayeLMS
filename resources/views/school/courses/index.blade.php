<x-layouts.app title="Courses">
    <p class="mb-4 text-sm text-slate-600">A course is created from a class page, so its students come from that class. Several sections of a grade can share one course.</p>
    @if ($courses->isEmpty())
        <x-empty-state title="No courses yet">
            Open one of your <a href="{{ route('school.classes.index') }}" class="text-indigo-700 hover:underline">classes</a> and choose “Set up course”.
        </x-empty-state>
    @else
        <x-table :headers="['Course', 'Subject / grade', 'Taught to', 'Modules', 'Lessons', 'Status']">
            @foreach ($courses as $course)
                <tr>
                    <td class="px-4 py-2"><a href="{{ route('school.courses.show', $course) }}" class="font-medium text-indigo-700 hover:underline">{{ $course->title }}</a></td>
                    <td class="px-4 py-2 text-slate-600">{{ $course->subject?->name ?? '—' }} · {{ $course->grade?->name ?? '—' }}</td>
                    <td class="px-4 py-2 text-slate-600">{{ $course->sections->map(fn ($s) => $s->offering?->section->label())->filter()->join(', ') ?: '—' }}</td>
                    <td class="px-4 py-2">{{ $course->modules_count }}</td>
                    <td class="px-4 py-2">{{ $course->lessons_count }}</td>
                    <td class="px-4 py-2"><x-badge :color="$course->status->color()">{{ $course->status->label() }}</x-badge></td>
                </tr>
            @endforeach
        </x-table>
    @endif
</x-layouts.app>
