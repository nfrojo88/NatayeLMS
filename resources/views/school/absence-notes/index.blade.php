@php use App\Domains\Attendance\Enums\AbsenceNoteStatus; @endphp
<x-layouts.app :title="__('Absence notes')">
    <nav class="mb-4 flex flex-wrap gap-2 text-sm">
        @foreach (AbsenceNoteStatus::cases() as $case)
            <a href="{{ route('school.absence-notes.index', ['status' => $case->value]) }}"
               class="rounded-full px-3 py-1 {{ $status === $case ? 'bg-indigo-600 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                {{ $case->label() }}@if ($case === AbsenceNoteStatus::Pending) ({{ $waiting }})@endif
            </a>
        @endforeach
    </nav>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <form method="GET" class="mb-4 flex items-end gap-3">
                <input type="hidden" name="status" value="{{ $status->value }}">
                <x-field :label="__('Search')" name="q" :value="$filters['q'] ?? null" :placeholder="__('Student name or admission no.')" />
                <x-button>{{ __('Filter') }}</x-button>
            </form>
            @error('note') <p class="mb-3 text-sm text-red-600">{{ $message }}</p> @enderror

            @forelse ($notes as $note)
                <div class="mb-3 rounded-xl border border-slate-200 bg-white p-4 text-sm">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('school.students.show', $note->student) }}" class="font-medium text-indigo-700 hover:underline">{{ $note->student->fullName() }}</a>
                        <span class="text-slate-500">{{ $note->student->admission_number }}</span>
                        <x-badge :color="$note->status->color()">{{ $note->status->label() }}</x-badge>
                    </div>
                    <p class="mt-1"><span class="font-medium">{{ $note->dateLabel() }}</span> · {{ $note->reason->label() }}</p>
                    @if ($note->details)<p class="mt-1 text-slate-600">{{ $note->details }}</p>@endif
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $note->guardian ? __('From :name', ['name' => $note->guardian->full_name]) : __('Recorded by :name', ['name' => $note->submittedBy?->name ?? '—']) }},
                        {{ $currentSchool->local($note->created_at, 'M j, H:i') }}
                        @if ($note->reviewed_at)
                            · {{ __('answered by :name, :date', ['name' => $note->reviewedBy?->name ?? '—', 'date' => $currentSchool->local($note->reviewed_at, 'M j, H:i')]) }}
                        @endif
                    </p>
                    @if ($note->review_note)<p class="mt-1 text-slate-700">{{ __('Reply: :reply', ['reply' => $note->review_note]) }}</p>@endif

                    @if ($note->isPending())
                        <form method="POST" action="{{ route('school.absence-notes.review', $note) }}" class="mt-3 flex flex-wrap items-end gap-2">
                            @csrf
                            <input type="text" name="review_note" maxlength="500" placeholder="{{ __('Reply to the family (needed when not accepting)') }}"
                                class="min-w-64 flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm">
                            <x-button name="decision" value="accept">{{ __('Accept') }}</x-button>
                            <button name="decision" value="decline" class="rounded-md border border-red-300 bg-white px-4 py-2 text-sm text-red-700 hover:bg-red-50">{{ __('Do not accept') }}</button>
                        </form>
                    @endif
                </div>
            @empty
                <x-empty-state :title="__('No notes here')">{{ $status === AbsenceNoteStatus::Pending ? __('Notes from families appear here for an answer.') : '' }}</x-empty-state>
            @endforelse

            <div class="mt-4">{{ $notes->links() }}</div>
        </div>

        <x-panel :title="__('Record a note')">
            <p class="mb-4 text-sm text-slate-600">{{ __('For a note given by phone or on paper. It is accepted straight away.') }}</p>
            <form method="POST" action="{{ route('school.absence-notes.store') }}" class="space-y-4">
                @csrf
                <x-select :label="__('Student')" name="student_id" :placeholder="__('Choose…')" required>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}" @selected((int) old('student_id') === $student->id)>{{ $student->fullName() }} ({{ $student->admission_number }})</option>
                    @endforeach
                </x-select>
                <x-field :label="__('First day')" name="starts_on" type="date" :value="$today->toDateString()" required />
                <x-field :label="__('Last day (if more than one)')" name="ends_on" type="date" />
                <x-select :label="__('Reason')" name="reason" required>
                    @foreach (\App\Domains\Attendance\Enums\AbsenceReason::cases() as $reason)
                        <option value="{{ $reason->value }}" @selected(old('reason') === $reason->value)>{{ $reason->label() }}</option>
                    @endforeach
                </x-select>
                <x-textarea :label="__('Details')" name="details" rows="2" maxlength="1000" />
                <x-button>{{ __('Record and accept') }}</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>
