@php use App\Domains\People\Models\Guardian; @endphp
<x-layouts.app :title="$guardian->full_name">
    <p class="mb-4 text-sm"><a href="{{ route('school.guardians.index') }}" class="text-indigo-700 hover:underline">← {{ __('Guardians') }}</a></p>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-panel :title="__('Contact details')">
            @php($status = $guardian->portalStatus())
            <p class="mb-4"><x-badge :color="Guardian::portalStatusColor($status)">{{ Guardian::portalStatusLabel($status) }}</x-badge></p>
            <form method="POST" action="{{ route('school.guardians.update', $guardian) }}" class="space-y-4">
                @csrf @method('PUT')
                <x-field :label="__('Full name')" name="full_name" :value="$guardian->full_name" maxlength="255" required />
                <x-field :label="__('Phone')" name="phone" :value="$guardian->phone" maxlength="32" />
                @if ($guardian->user_id === null)
                    <x-field :label="__('Email')" name="email" type="email" :value="$guardian->email" maxlength="255" />
                    <p class="text-xs text-slate-500">{{ __('With an email, the guardian is invited to the parent portal once a link is verified.') }}</p>
                @else
                    <p class="text-sm"><span class="text-slate-500">{{ __('Email') }}:</span> {{ $guardian->email }}</p>
                    <p class="text-xs text-slate-500">{{ __('This is also their sign-in. Change it under Sign-in and account.') }}</p>
                @endif
                <x-textarea :label="__('Address')" name="address" :value="$guardian->address" rows="2" maxlength="500" />
                <x-button>{{ __('Save details') }}</x-button>
            </form>
        </x-panel>

        <div class="space-y-6">
            @foreach ($guardian->studentLinks as $link)
                <x-panel :title="$link->student->fullName()">
                    <p class="mb-3 text-sm">
                        @if ($link->isVerified())
                            <x-badge color="green">{{ __('Verified') }}</x-badge>
                            <span class="text-xs text-slate-500">{{ $link->verifiedBy ? __('verified :date by :name', ['date' => $currentSchool->local($link->verified_at, 'M j, Y'), 'name' => $link->verifiedBy->name]) : __('verified :date', ['date' => $currentSchool->local($link->verified_at, 'M j, Y')]) }}</span>
                        @else
                            <x-badge color="amber">{{ __('Not verified') }}</x-badge>
                        @endif
                        · <a href="{{ route('school.students.show', $link->student) }}" class="text-indigo-700 hover:underline">{{ __('Student page') }}</a>
                    </p>
                    <form method="POST" action="{{ route('school.guardians.links.update', [$guardian, $link]) }}" class="space-y-3 text-sm">
                        @csrf @method('PUT')
                        <x-field :label="__('Relationship')" name="relationship" :value="$link->relationship" maxlength="50" required />
                        @foreach ([
                            'is_primary' => __('Primary contact'),
                            'can_pick_up' => __('May pick the child up'),
                            'can_view_academic' => __('Sees marks, results and coursework'),
                            'can_receive_notifications' => __('Receives notifications'),
                        ] as $field => $label)
                            <label class="flex items-center gap-2">
                                <input type="hidden" name="{{ $field }}" value="0">
                                <input type="checkbox" name="{{ $field }}" value="1" @checked($link->{$field})>
                                {{ $label }}
                            </label>
                        @endforeach
                        <x-button>{{ __('Save link') }}</x-button>
                    </form>
                    @unless ($link->isVerified())
                        <form method="POST" action="{{ route('school.students.guardians.verify', [$link->student, $link]) }}" class="mt-3">
                            @csrf
                            <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">{{ __('Verify') }}</button>
                        </form>
                    @endunless
                </x-panel>
            @endforeach

            @if ($membership)
                @include('school.members._account_help', ['membership' => $membership->load('user')])
            @endif
        </div>
    </div>
</x-layouts.app>
