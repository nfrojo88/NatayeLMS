<x-layouts.app :title="$student->fullName()">
    <div class="mb-6 flex flex-wrap items-center gap-3 text-sm">
        @include('school.students._photo', ['student' => $student, 'size' => 'h-14 w-14'])
        <span class="font-medium tabular-nums tracking-tight">{{ $student->admission_number }}</span>
        @include('school.students._status', ['status' => $student->status])
        @if ($activeEnrollment)
            <span>{{ $activeEnrollment->section->label() }} · {{ $activeEnrollment->academicYear->name }}</span>
        @endif
        @if ($student->user)
            <x-badge color="indigo">{{ __('Has login: :email', ['email' => $student->user->email]) }}</x-badge>
        @endif
        @can('students.manage')
            <a href="{{ route('school.students.edit', $student) }}" class="text-indigo-700 hover:underline">{{ __('Edit details') }}</a>
            <a href="{{ route('school.students.id-card', $student) }}" class="text-indigo-700 hover:underline">{{ __('ID card') }}</a>
            <form method="POST" action="{{ route('school.students.export', $student) }}" class="inline">
                @csrf
                <button type="submit" class="text-indigo-700 hover:underline" title="{{ __('A copy of everything the school holds about this student, for a family that asks to see it. The download is recorded in the audit log.') }}">{{ __('Download data (JSON)') }}</button>
            </form>
        @endcan
        <a href="{{ route('school.students.behaviour', $student) }}" class="text-indigo-700 hover:underline">{{ __('Behaviour notes') }}</a>
        <a href="{{ route('school.students.health', $student) }}" class="text-indigo-700 hover:underline">{{ __('Health information') }}</a>
        <a href="{{ route('school.students.pickup', $student) }}" class="text-indigo-700 hover:underline">{{ __('Pickup and early leave') }}</a>
        @can('fees.manage')
            <a href="{{ route('school.fees.students.show', $student) }}" class="text-indigo-700 hover:underline">{{ __('School fees') }}</a>
        @endcan
        @can('transport.manage')
            @php($busRider = \App\Domains\Transport\Models\BusRider::where('student_id', $student->id)->with('route', 'stop')->first())
            @if ($busRider)
                <a href="{{ route('school.transport.show', $busRider->route) }}" class="text-indigo-700 hover:underline">{{ __('Bus: :route', ['route' => collect([$busRider->route->name, $busRider->stop?->name])->filter()->join(' · ')]) }}</a>
            @endif
        @endcan
        @if (\App\Http\Controllers\School\Students\StudentProgressController::canSee(request(), $student, app(\App\Domains\Tenancy\CurrentSchool::class)))
            <a href="{{ route('school.students.progress', $student) }}" class="text-indigo-700 hover:underline">{{ __('Progress report') }}</a>
        @endif
        @if (auth()->user()->can('students.manage') || auth()->user()->can('report_cards.manage'))
            <a href="{{ route('school.students.transcript', $student) }}" class="text-indigo-700 hover:underline">{{ __('Transcript') }}</a>
        @endif
        @if (($showMessages ?? false) && app(\App\Domains\Communication\MessagingAccess::class)->staffCanMessageAbout($student))
            <a href="{{ route('messages.create', ['student' => $student->id]) }}" class="text-indigo-700 hover:underline">{{ __('Message parents') }}</a>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-panel :title="__('Details')">
            <dl class="grid grid-cols-3 gap-2 text-sm">
                <dt class="text-slate-500">{{ __('Date of birth') }}</dt><dd class="col-span-2">{{ $student->date_of_birth?->translatedFormat('M j, Y') ?: '—' }}</dd>
                <dt class="text-slate-500">{{ __('Gender') }}</dt><dd class="col-span-2">{{ $student->gender ?? '—' }}</dd>
                @if ($student->campus)
                    <dt class="text-slate-500">{{ __('Campus') }}</dt><dd class="col-span-2">{{ $student->campus->name }}</dd>
                @endif
                <dt class="text-slate-500">{{ __('Admitted') }}</dt><dd class="col-span-2">{{ $student->admission_date?->translatedFormat('M j, Y') ?: '—' }}</dd>
            </dl>
        </x-panel>

        <x-panel :title="__('Enrollment')">
            @if ($student->enrollments->isEmpty())
                <p class="mb-4 text-sm text-slate-500">{{ __('Not enrolled in any class yet.') }}</p>
            @else
                <ul class="mb-4 divide-y divide-slate-100 text-sm">
                    @foreach ($student->enrollments as $enrollment)
                        <li class="flex justify-between py-1.5">
                            <span>{{ $enrollment->academicYear->name }} · {{ $enrollment->section->label() }}</span>
                            <span class="text-slate-500">{{ $enrollment->status->label() }}{{ $enrollment->exit_date ? ' '.$enrollment->exit_date->translatedFormat('M j, Y') : '' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            @can('students.manage')
                @if (! $activeEnrollment && $student->status->canEnroll())
                    @if ($sections->isEmpty())
                        <p class="text-sm text-slate-500">{{ __('Set a current academic year with sections to enroll this student.') }}</p>
                    @else
                        <form method="POST" action="{{ route('school.students.enroll', $student) }}" class="flex items-end gap-2">
                            @csrf
                            <x-select :label="__('Enroll in')" name="section_id" required>
                                @foreach ($sections as $section)
                                    <option value="{{ $section->id }}">{{ $section->label() }} ({{ $section->academicYear->name }})</option>
                                @endforeach
                            </x-select>
                            <x-button>{{ __('Enroll') }}</x-button>
                        </form>
                    @endif
                @elseif ($activeEnrollment && $sameGradeSections->isNotEmpty())
                    <form method="POST" action="{{ route('school.students.move', $student) }}" class="flex items-end gap-2">
                        @csrf
                        <x-select :label="__('Move to section')" name="section_id" required>
                            @foreach ($sameGradeSections as $section)
                                <option value="{{ $section->id }}">{{ $section->label() }}</option>
                            @endforeach
                        </x-select>
                        <x-button>{{ __('Move') }}</x-button>
                    </form>
                @endif
            @endcan
        </x-panel>

        <x-panel :title="__('Guardians')">
            @if ($student->guardianLinks->isEmpty())
                <p class="mb-4 text-sm text-slate-500">{{ __('No guardians linked.') }}</p>
            @else
                <ul class="mb-4 divide-y divide-slate-100 text-sm">
                    @foreach ($student->guardianLinks as $link)
                        <li class="py-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span>
                                    @can('guardians.manage')<a href="{{ route('school.guardians.show', $link->guardian) }}" class="font-medium text-indigo-700 hover:underline">{{ $link->guardian->full_name }}</a>@else<span class="font-medium">{{ $link->guardian->full_name }}</span>@endcan
                                    <span class="text-slate-500">· {{ $link->relationship }}</span>
                                    @if ($link->is_primary) <x-badge color="indigo">{{ __('Primary') }}</x-badge> @endif
                                    @if ($link->isVerified())
                                        <x-badge color="green">{{ __('Verified') }}</x-badge>
                                    @else
                                        <x-badge color="amber">{{ __('Not verified') }}</x-badge>
                                    @endif
                                </span>
                                @can('guardians.manage')
                                    <span class="flex gap-3">
                                        @unless ($link->isVerified())
                                            <form method="POST" action="{{ route('school.students.guardians.verify', [$student, $link]) }}">
                                                @csrf
                                                <button class="text-xs text-indigo-700 hover:underline">{{ __('Verify') }}</button>
                                            </form>
                                        @endunless
                                        @if ($guardianMemberships->has($link->guardian->user_id))
                                            <a href="{{ route('school.members.account.show', $guardianMemberships[$link->guardian->user_id]) }}" class="text-xs text-indigo-700 hover:underline">{{ __('Sign-in help') }}</a>
                                        @endif
                                        <form method="POST" action="{{ route('school.students.guardians.destroy', [$student, $link]) }}">
                                            @csrf @method('DELETE')
                                            <button class="text-xs text-red-700 hover:underline">{{ __('Unlink') }}</button>
                                        </form>
                                    </span>
                                @endcan
                            </div>
                            <div class="text-xs text-slate-500">
                                {{ collect([$link->guardian->phone, $link->guardian->email])->filter()->join(' · ') }}
                                @if ($link->isVerified()) · {{ $link->verifiedBy ? __('verified :date by :name', ['date' => $currentSchool->local($link->verified_at, 'M j, Y'), 'name' => $link->verifiedBy->name]) : __('verified :date', ['date' => $currentSchool->local($link->verified_at, 'M j, Y')]) }} @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            @can('guardians.manage')
                <details class="text-sm">
                    <summary class="cursor-pointer text-indigo-700">{{ __('Link a guardian') }}</summary>
                    <form method="POST" action="{{ route('school.students.guardians.store', $student) }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                        @csrf
                        <x-field :label="__('Full name')" name="full_name" required />
                        <x-field :label="__('Relationship')" name="relationship" required />
                        <x-field :label="__('Phone')" name="phone" />
                        <x-field :label="__('Email')" name="email" type="email" />
                        <input type="hidden" name="is_primary" value="0">
                        <label class="flex items-center gap-2"><input type="checkbox" name="is_primary" value="1" class="rounded border-slate-300"> {{ __('Primary guardian') }}</label>
                        <input type="hidden" name="can_pick_up" value="0">
                        <label class="flex items-center gap-2"><input type="checkbox" name="can_pick_up" value="1" checked class="rounded border-slate-300"> {{ __('Can pick up') }}</label>
                        <input type="hidden" name="can_view_academic" value="0">
                        <label class="flex items-center gap-2"><input type="checkbox" name="can_view_academic" value="1" checked class="rounded border-slate-300"> {{ __('Can see academic records') }}</label>
                        <input type="hidden" name="can_receive_notifications" value="0">
                        <label class="flex items-center gap-2"><input type="checkbox" name="can_receive_notifications" value="1" checked class="rounded border-slate-300"> {{ __('Receives notifications') }}</label>
                        <div class="sm:col-span-2"><x-button>{{ __('Link guardian') }}</x-button></div>
                    </form>
                </details>
            @endcan
        </x-panel>

        @if ($activeEnrollment)
            <x-panel :title="__('Attendance').' · '.$activeEnrollment->academicYear->name">
                @if ($attendance->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('No submitted attendance yet this year.') }}</p>
                @else
                    <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                        @foreach (\App\Domains\Attendance\Enums\AttendanceStatus::cases() as $status)
                            <div>
                                <dt class="text-slate-500">{{ $status->label() }}</dt>
                                <dd class="text-lg font-semibold">{{ $attendance->get($status->value, 0) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <p class="mt-2 text-xs text-slate-500">{{ __('Counted per class period, from submitted and approved registers.') }}</p>
                @endif
            </x-panel>
        @endif

        <x-panel :title="__('Status history')">
            <ul class="mb-4 divide-y divide-slate-100 text-sm">
                @foreach ($student->statusChanges as $change)
                    <li class="py-1.5">
                        <span class="font-medium">{{ $change->to_status->label() }}</span>
                        <span class="text-slate-500">· {{ $currentSchool->local($change->changed_at, 'M j, Y') }}{{ $change->changedBy ? ' · '.$change->changedBy->name : '' }}</span>
                        @if ($change->reason) <div class="text-xs text-slate-500">{{ $change->reason }}</div> @endif
                    </li>
                @endforeach
            </ul>

            @can('students.manage')
                @unless ($student->status->hasLeft())
                    <details class="text-sm">
                        <summary class="cursor-pointer text-red-700">{{ __('Record transfer, withdrawal or graduation') }}</summary>
                        <form method="POST" action="{{ route('school.students.leave', $student) }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                            @csrf
                            <x-select :label="__('New status')" name="status" required>
                                <option value="transferred">{{ __('Transferred to another school') }}</option>
                                <option value="withdrawn">{{ __('Withdrawn') }}</option>
                                <option value="graduated">{{ __('Graduated') }}</option>
                            </x-select>
                            <x-field :label="__('Date')" name="date" type="date" :value="now()->toDateString()" />
                            <x-field :label="__('Reason')" name="reason" required class="sm:col-span-2" />
                            <div class="sm:col-span-2"><x-button variant="danger">{{ __('Save') }}</x-button></div>
                        </form>
                    </details>
                @endunless
            @endcan
        </x-panel>

        @if ($accountMembership)
            @include('school.members._account_help', ['membership' => $accountMembership])
        @endif
    </div>
</x-layouts.app>
