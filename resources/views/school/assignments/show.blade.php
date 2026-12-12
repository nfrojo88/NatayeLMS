<x-layouts.app :title="$assignment->title">
    <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-600">
        <a href="{{ route('school.classes.show', $offering) }}" class="text-indigo-700 hover:underline">← {{ $offering->label() }}</a>
        <x-badge :color="$assignment->status->color()">{{ $assignment->status->label() }}</x-badge>
        <span>{{ __('Out of :max', ['max' => (float) $assignment->max_score]) }}</span>
        <span>{{ __('Due :date', ['date' => $assignment->due_at ? $currentSchool->local($assignment->due_at) : '—']) }}</span>
        <span>{{ $assignment->submission_type->label() }}</span>
        @if ($targeted)<span>{{ __('Selected students only') }}</span>@endif
    </div>

    <div class="mb-6 flex flex-wrap gap-3">
        @if ($assignment->status !== \App\Domains\Assignments\Enums\AssignmentStatus::Closed)
            <a href="{{ route('school.assignments.edit', $assignment) }}" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">{{ __('Edit') }}</a>
        @endif
        @if ($assignment->status === \App\Domains\Assignments\Enums\AssignmentStatus::Draft)
            <form method="POST" action="{{ route('school.assignments.publish', $assignment) }}">@csrf <x-button>{{ __('Publish to students') }}</x-button></form>
        @elseif ($assignment->status === \App\Domains\Assignments\Enums\AssignmentStatus::Published)
            <form method="POST" action="{{ route('school.assignments.close', $assignment) }}">@csrf
                <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">{{ __('Close submissions') }}</button></form>
        @endif
        @if ($assignment->status !== \App\Domains\Assignments\Enums\AssignmentStatus::Draft)
            <form method="POST" action="{{ route('school.assignments.release', $assignment) }}">@csrf
                <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">{{ __('Release all grades') }}</button></form>
        @endif
    </div>

    @if ($assignment->instructions)
        <x-panel :title="__('Instructions')" class="mb-6">
            <p class="whitespace-pre-line text-sm text-slate-700">{{ $assignment->instructions }}</p>
        </x-panel>
    @endif

    <x-table :headers="[__('Student'), __('Submission'), __('Grade')]">
        @foreach ($students as $student)
            @php($latest = $submissions->get($student->id)?->first())
            <tr class="align-top">
                <td class="px-4 py-3 font-medium">{{ $student->fullName() }}</td>
                <td class="px-4 py-3">
                    @if ($latest)
                        <p class="text-slate-600">{{ __('Attempt :number', ['number' => $latest->attempt_number]) }} · {{ $currentSchool->local($latest->submitted_at) }}
                            @if ($latest->is_late) <x-badge color="amber">{{ __('Late') }}</x-badge> @endif</p>
                        @if ($latest->text_response)
                            <p class="mt-1 max-w-xl whitespace-pre-line text-slate-800">{{ Str::limit($latest->text_response, 600) }}</p>
                        @endif
                        @foreach ($latest->files as $file)
                            <a href="{{ \App\Http\Controllers\School\Assessment\AssignmentController::fileUrl($file) }}" class="mr-3 text-indigo-700 hover:underline">{{ $file->original_filename }}</a>
                            <span class="text-xs text-slate-500">{{ $file->humanSize() }}</span>
                        @endforeach
                    @else
                        <span class="text-slate-400">{{ __('Not submitted') }}</span>
                    @endif
                </td>
                <td class="px-4 py-3">
                    @if ($latest)
                        <form method="POST" action="{{ route('school.submissions.grade', $latest) }}" class="flex flex-wrap items-end gap-2">
                            @csrf @method('PUT')
                            <input type="number" name="score" step="0.5" min="0" max="{{ (float) $assignment->max_score }}" value="{{ $latest->grade ? (float) $latest->grade->score : '' }}" aria-label="{{ __('Score for :name', ['name' => $student->fullName()]) }}"
                                   class="w-20 rounded-md border border-slate-300 px-2 py-1 text-sm" required>
                            <input type="text" name="feedback" value="{{ $latest->grade?->feedback }}" placeholder="{{ __('Feedback') }}" aria-label="{{ __('Feedback for :name', ['name' => $student->fullName()]) }}"
                                   class="w-56 rounded-md border border-slate-300 px-2 py-1 text-sm">
                            <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="release" value="1" @checked($latest->grade?->isReleased())> {{ __('Release') }}</label>
                            <button class="rounded-md bg-indigo-600 px-3 py-1 text-xs font-medium text-white hover:bg-indigo-700">{{ __('Save') }}</button>
                        </form>
                        @if ($latest->grade?->isReleased())<p class="mt-1 text-xs text-green-700">{{ __('Released to the student') }}</p>@endif
                    @endif
                </td>
            </tr>
        @endforeach
    </x-table>
</x-layouts.app>
