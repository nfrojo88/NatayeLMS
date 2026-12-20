@php use App\Domains\Admissions\ApplicationStatus; @endphp
<x-layouts.app :title="$application->childName()" :subtitle="collect([$application->grade->name, $application->reference, __('Applied :date', ['date' => $school->local($application->created_at, 'M j, Y')])])->join(' · ')">
    <p class="mb-4 text-sm"><a href="{{ route('school.applications.index') }}" class="text-indigo-700 hover:underline">← {{ __('Applications') }}</a></p>

    @if ($matches->isNotEmpty())
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
            {{ __('A student with the same name and date of birth is already in the school:') }}
            @foreach ($matches as $match)
                <a href="{{ route('school.students.show', $match) }}" class="font-medium underline">{{ $match->fullName() }} ({{ $match->admission_number }})</a>
            @endforeach
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-panel :title="__('Application')">
                <div class="mb-4"><x-badge :color="$application->status->color()">{{ $application->status->label() }}</x-badge>
                    @if ($application->decided_at)<span class="ml-2 text-xs text-slate-500">{{ __('Decided by :name on :date', ['name' => $application->decidedBy?->user?->name ?? '—', 'date' => $school->local($application->decided_at, 'M j, Y')]) }}</span>@endif
                </div>
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    @foreach ([
                        [__('Date of birth'), $application->date_of_birth->translatedFormat('M j, Y').' · '.__('Age :age', ['age' => $application->date_of_birth->age])],
                        [__('Gender'), $application->gender ? __($application->gender) : '—'],
                        [__('Current or last school'), $application->previous_school ?? '—'],
                        [__('Parent or guardian'), $application->guardian_name.' ('.$application->relationship.')'],
                        [__('Phone'), $application->phone],
                        [__('Email'), $application->email ?? '—'],
                    ] as [$label, $value])
                        <div><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="font-medium">{{ $value }}</dd></div>
                    @endforeach
                </dl>
                @if ($application->notes)
                    <div class="mt-4 text-sm"><p class="text-xs text-slate-500">{{ __('From the family') }}</p><p class="whitespace-pre-line">{{ $application->notes }}</p></div>
                @endif
                @if ($application->interview_at)
                    <p class="mt-4 text-sm">{{ __('Interview: :date', ['date' => $school->local($application->interview_at, 'l, M j, Y · H:i')]) }}@if ($application->interview_note) · {{ $application->interview_note }}@endif</p>
                @endif
                @if ($application->decision_note)
                    <p class="mt-2 text-sm text-slate-600">{{ __('Message to the family: :note', ['note' => $application->decision_note]) }}</p>
                @endif
                @if ($application->student)
                    <p class="mt-4 text-sm"><a href="{{ route('school.students.show', $application->student) }}" class="font-medium text-indigo-700 hover:underline">{{ __('Student record: :name', ['name' => $application->student->fullName()]) }}</a></p>
                @endif
            </x-panel>

            <x-panel :title="__('Office notes')">
                <form method="POST" action="{{ route('school.applications.note', $application) }}" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <x-textarea :label="__('Only staff see this')" name="staff_note" rows="3" maxlength="2000" :value="$application->staff_note" :hint="__('For example the entrance test result or the documents received.')" />
                    <x-button variant="secondary" size="sm">{{ __('Save note') }}</x-button>
                </form>
            </x-panel>
        </div>

        <div class="space-y-6">
            @if ($application->status->isOpen())
                <x-panel :title="__('Book an interview')">
                    <form method="POST" action="{{ route('school.applications.interview', $application) }}" class="space-y-4">
                        @csrf
                        <x-field :label="__('Date and time')" name="interview_at" type="datetime-local" required :value="$application->interview_at ? $school->local($application->interview_at, 'Y-m-d\TH:i') : null" />
                        <x-field :label="__('What to bring (optional)')" name="interview_note" maxlength="255" :value="$application->interview_note" :hint="__('For example: birth certificate and last report card.')" />
                        <x-button variant="secondary">{{ __('Book interview') }}</x-button>
                    </form>
                </x-panel>
            @endif

            @if ($application->status->isOpen() || $application->status === ApplicationStatus::Accepted)
                <x-panel :title="__('Decision')">
                    <form method="POST" action="{{ route('school.applications.decide', $application) }}" class="space-y-4">
                        @csrf
                        <x-select :label="__('Decision')" name="status" required>
                            @foreach ([ApplicationStatus::Accepted, ApplicationStatus::Waitlisted, ApplicationStatus::Declined] as $case)
                                <option value="{{ $case->value }}" @selected($application->status === $case)>{{ $case->label() }}</option>
                            @endforeach
                        </x-select>
                        <x-textarea :label="__('Message to the family (optional)')" name="decision_note" rows="3" maxlength="500" :value="$application->decision_note" />
                        <x-button>{{ __('Save decision') }}</x-button>
                    </form>
                </x-panel>
            @endif

            @if ($application->status === ApplicationStatus::Accepted)
                <x-panel :title="__('Admit as a student')">
                    <form method="POST" action="{{ route('school.applications.admit', $application) }}" class="space-y-4">
                        @csrf
                        <x-field :label="__('Admission number')" name="admission_number" maxlength="50" required :value="old('admission_number')" />
                        <x-select :label="__('Section this year')" name="section_id" :placeholder="__('Enroll later')">
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}" @selected((int) old('section_id') === $section->id)>{{ $section->label() }}@if ($section->capacity) · {{ __(':count of :seats places', ['count' => $section->active_enrollments_count, 'seats' => $section->capacity]) }}@endif</option>
                            @endforeach
                        </x-select>
                        <p class="text-xs text-slate-500">{{ __('Creates the student record and links the parent from the application, ready to verify.') }}</p>
                        <x-button>{{ __('Admit') }}</x-button>
                    </form>
                </x-panel>
            @endif
        </div>
    </div>
</x-layouts.app>
