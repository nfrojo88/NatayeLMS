<x-layouts.app :title="$membership->user->name">
    <div class="grid max-w-3xl gap-6">
        <form method="POST" action="{{ route('school.staff.update', $membership) }}" class="space-y-4 rounded-xl border border-slate-200 bg-white p-6">
            @csrf @method('PUT')
            <p class="text-sm text-slate-600">{{ $membership->user->email }} · {{ $membership->membership_status->label() }}</p>
            @include('school.staff._roles', ['selected' => $membership->roles->pluck('code')->all()])
            <x-button>{{ __('Save roles') }}</x-button>
        </form>

        <form method="POST" action="{{ route('school.staff.profile', $membership) }}" class="rounded-xl border border-slate-200 bg-white p-6">
            @csrf @method('PUT')
            <h2 class="mb-4 font-semibold">{{ __('Staff profile') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field :label="__('Employee number')" name="employee_number" :value="$profile?->employee_number" />
                <x-field :label="__('Job title')" name="job_title" :value="$profile?->job_title" />
                <x-select :label="__('Employment status')" name="employment_status" required>
                    @foreach (\App\Domains\People\Models\StaffProfile::EMPLOYMENT_STATUSES as $status)
                        <option value="{{ $status }}" @selected(old('employment_status', $profile?->employment_status ?? 'active') === $status)>{{ __(ucfirst(str_replace('_', ' ', $status))) }}</option>
                    @endforeach
                </x-select>
                <x-field :label="__('Hire date')" name="hire_date" type="date" :value="$profile?->hire_date?->toDateString()" />
                @if ($campuses->isNotEmpty())
                    <x-select :label="__('Campus')" name="campus_id" :placeholder="__('Not set')">
                        @foreach ($campuses as $campus)
                            <option value="{{ $campus->id }}" @selected(old('campus_id', $membership->campus_id) == $campus->id)>{{ $campus->name }}</option>
                        @endforeach
                    </x-select>
                @endif
            </div>
            <div class="mt-4"><x-button>{{ __('Save profile') }}</x-button></div>
        </form>

        @include('school.members._account_help', ['membership' => $membership])

        <div class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="mb-2 font-semibold">{{ __('Access') }}</h2>
            @if ($membership->membership_status === \App\Domains\Tenancy\Enums\MembershipStatus::Suspended)
                <form method="POST" action="{{ route('school.staff.reactivate', $membership) }}">
                    @csrf
                    <x-button>{{ __('Restore access') }}</x-button>
                </form>
            @elseif ($membership->user_id !== auth()->id())
                <form method="POST" action="{{ route('school.staff.suspend', $membership) }}">
                    @csrf
                    <x-button variant="danger">{{ __('Suspend access') }}</x-button>
                </form>
            @else
                <p class="text-sm text-slate-500">{{ __('You can\'t suspend your own access.') }}</p>
            @endif
        </div>
    </div>
</x-layouts.app>
