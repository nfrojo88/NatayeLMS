<x-layouts.app :title="__('Leave')" :subtitle="__('Ask for days away from school. You get a notification when your request is answered.')">
    @if ($canApprove)
        <p class="mb-4 text-sm">
            <a href="{{ route('school.leave.requests') }}" class="font-medium text-indigo-700 hover:underline">{{ __('Requests to answer') }}</a>
            @if ($waiting > 0) <x-badge color="amber">{{ $waiting }}</x-badge> @endif
        </p>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-3 lg:col-span-2">
            @forelse ($requests as $leave)
                <article class="card p-4 text-sm">
                    <header class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-slate-900">
                            {{ $leave->starts_on->translatedFormat('D, M j') }}@if ($leave->days() > 1) – {{ $leave->ends_on->translatedFormat('D, M j') }}@endif
                            <span class="font-normal text-slate-500">· {{ trans_choice('{1} :count day|[2,*] :count days', $leave->days()) }} · {{ $leave->reason->label() }}</span>
                        </span>
                        <x-badge :color="$leave->status->color()">{{ $leave->status->label() }}</x-badge>
                    </header>
                    @if ($leave->note)
                        <p class="mt-1 text-slate-600">{{ $leave->note }}</p>
                    @endif
                    @if ($leave->decidedBy?->user)
                        <p class="mt-2 text-xs text-slate-500">{{ __(':name, :date', ['name' => $leave->decidedBy->user->name, 'date' => $currentSchool->local($leave->decided_at, 'M j')]) }}@if ($leave->decision_note): “{{ $leave->decision_note }}”@endif</p>
                    @endif
                    @if ($leave->status === \App\Domains\Timetable\Enums\LeaveStatus::Pending)
                        <form method="POST" action="{{ route('school.leave.withdraw', $leave) }}" class="mt-2" data-confirm="{{ __('Withdraw this request?') }}">
                            @csrf
                            <button class="text-xs text-red-700 hover:underline">{{ __('Withdraw') }}</button>
                        </form>
                    @endif
                </article>
            @empty
                <x-empty-state icon="calendar" :title="__('No leave requests yet')">{{ __('Ask for leave with the form. Requests go to the academic director.') }}</x-empty-state>
            @endforelse
        </div>

        <x-panel :title="__('Ask for leave')">
            <form method="POST" action="{{ route('school.leave.store') }}" class="space-y-4">
                @csrf
                <x-field :label="__('First day')" name="starts_on" type="date" :value="old('starts_on', $today)" required />
                <x-field :label="__('Last day')" name="ends_on" type="date" :value="old('ends_on', $today)" required />
                <x-select :label="__('Reason')" name="reason" required>
                    @foreach (\App\Domains\Timetable\Enums\StaffAbsenceReason::cases() as $reason)
                        <option value="{{ $reason->value }}" @selected(old('reason') === $reason->value)>{{ $reason->label() }}</option>
                    @endforeach
                </x-select>
                <x-textarea :label="__('Note (optional)')" name="note" rows="3" maxlength="300" :hint="__('Anything the school should know, such as work you have set for your classes.')" />
                <x-button>{{ __('Send request') }}</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>
