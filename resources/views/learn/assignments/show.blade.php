@php use App\Domains\Assignments\Actions\SubmitAssignment; @endphp
<x-layouts.app :title="$assignment->title">
    <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600">
        <a href="{{ route('learn.assignments.index') }}" class="text-indigo-700 hover:underline">← {{ __('My work') }}</a>
        <span>{{ $assignment->offering->subject->name }}</span>
        <span>{{ __('Out of :score', ['score' => (float) $assignment->max_score]) }}</span>
        <span>{{ __('Due :date', ['date' => $assignment->due_at ? $school->local($assignment->due_at) : '—']) }}</span>
        <span>{{ __(':used / :max attempts used', ['used' => $submissions->count(), 'max' => $assignment->max_attempts]) }}</span>
    </div>

    @if ($assignment->instructions)
        <x-panel :title="__('Instructions')" class="mb-6">
            <p class="whitespace-pre-line text-sm text-slate-700">{{ $assignment->instructions }}</p>
        </x-panel>
    @endif

    @if ($canSubmit)
        <x-panel :title="__('Submit your work')" class="mb-6 max-w-3xl">
            @if ($assignment->isPastDue())
                <p class="mb-3 text-sm text-amber-700">{{ __('The due date has passed. Your submission will be marked late.') }}</p>
            @endif
            <form method="POST" action="{{ route('learn.assignments.submit', $assignment) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @if ($assignment->submission_type->allowsText())
                    <x-textarea :label="__('Your answer')" name="text_response" rows="8" />
                @endif
                @if ($assignment->submission_type->allowsFiles())
                    <label class="block text-sm">
                        <span class="mb-1 block font-medium text-slate-700">{{ __('Files (up to :count, :size MB each)', ['count' => SubmitAssignment::MAX_FILES, 'size' => SubmitAssignment::MAX_KILOBYTES / 1024]) }}</span>
                        <input type="file" name="files[]" multiple accept=".{{ implode(',.', SubmitAssignment::EXTENSIONS) }}">
                        @error('files') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        @error('files.*') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>
                @endif
                <x-button>{{ __('Submit') }}</x-button>
            </form>
        </x-panel>
    @endif

    <x-panel :title="__('Your submissions')">
        @forelse ($submissions as $submission)
            <div class="border-b border-slate-100 py-3 text-sm last:border-0">
                <p class="text-slate-500">{{ __('Attempt :number', ['number' => $submission->attempt_number]) }} · {{ $school->local($submission->submitted_at) }}
                    @if ($submission->is_late) <x-badge color="amber">{{ __('Late') }}</x-badge> @endif</p>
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
            <p class="text-sm text-slate-500">{{ __('You have not submitted anything yet.') }}</p>
        @endforelse
    </x-panel>
</x-layouts.app>
