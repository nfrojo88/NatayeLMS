@php use App\Domains\Assignments\Actions\SubmitAssignment; @endphp
<x-layouts.app :title="$assignment->title">
    <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600">
        <a href="{{ route('learn.assignments.index') }}" class="text-indigo-700 hover:underline">← My work</a>
        <span>{{ $assignment->offering->subject->name }}</span>
        <span>Out of {{ (float) $assignment->max_score }}</span>
        <span>Due {{ $assignment->due_at ? $school->local($assignment->due_at) : '—' }}</span>
        <span>{{ $submissions->count() }} / {{ $assignment->max_attempts }} {{ Str::plural('attempt', $assignment->max_attempts) }} used</span>
    </div>

    @if ($assignment->instructions)
        <x-panel title="Instructions" class="mb-6">
            <p class="whitespace-pre-line text-sm text-slate-700">{{ $assignment->instructions }}</p>
        </x-panel>
    @endif

    @if ($canSubmit)
        <x-panel title="Submit your work" class="mb-6 max-w-3xl">
            @if ($assignment->isPastDue())
                <p class="mb-3 text-sm text-amber-700">The due date has passed. Your submission will be marked late.</p>
            @endif
            <form method="POST" action="{{ route('learn.assignments.submit', $assignment) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @if ($assignment->submission_type->allowsText())
                    <x-textarea label="Your answer" name="text_response" rows="8" />
                @endif
                @if ($assignment->submission_type->allowsFiles())
                    <label class="block text-sm">
                        <span class="mb-1 block font-medium text-slate-700">Files (up to {{ SubmitAssignment::MAX_FILES }}, {{ SubmitAssignment::MAX_KILOBYTES / 1024 }} MB each)</span>
                        <input type="file" name="files[]" multiple accept=".{{ implode(',.', SubmitAssignment::EXTENSIONS) }}">
                        @error('files') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        @error('files.*') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>
                @endif
                <x-button>Submit</x-button>
            </form>
        </x-panel>
    @endif

    <x-panel title="Your submissions">
        @forelse ($submissions as $submission)
            <div class="border-b border-slate-100 py-3 text-sm last:border-0">
                <p class="text-slate-500">Attempt {{ $submission->attempt_number }} · {{ $school->local($submission->submitted_at) }}
                    @if ($submission->is_late) <x-badge color="amber">Late</x-badge> @endif</p>
                @if ($submission->text_response)<p class="mt-1 whitespace-pre-line">{{ $submission->text_response }}</p>@endif
                @foreach ($submission->files as $file)
                    <a href="{{ \App\Http\Controllers\School\Assessment\AssignmentController::fileUrl($file) }}" class="mr-3 text-indigo-700 hover:underline">{{ $file->original_filename }}</a>
                @endforeach
                @if ($submission->grade?->isReleased())
                    <div class="mt-2 rounded-md bg-green-50 px-3 py-2 text-green-900">
                        <strong>{{ (float) $submission->grade->score }} / {{ (float) $assignment->max_score }}</strong>
                        @if ($submission->grade->feedback)<p class="mt-1 whitespace-pre-line">{{ $submission->grade->feedback }}</p>@endif
                    </div>
                @endif
            </div>
        @empty
            <p class="text-sm text-slate-500">You haven't submitted anything yet.</p>
        @endforelse
    </x-panel>
</x-layouts.app>
