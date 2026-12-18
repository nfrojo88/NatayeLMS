<x-layouts.app :title="__('Pickup and early leave · :name', ['name' => $student->fullName()])"
    :subtitle="($family ?? false) ? __('Parents allowed to collect :name are on the list already. Add anyone else who may collect :name, such as a relative or a driver.', ['name' => $student->first_name]) : __('Who may collect the student, and the days the student left school early.')">
    @if ($back)
        <p class="mb-4 text-sm"><a href="{{ $back[0] }}" class="text-indigo-700 hover:underline">← {{ $back[1] }}</a></p>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-panel :title="__('Allowed to collect')">
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($guardians as $link)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span><span class="font-medium">{{ $link->guardian->full_name }}</span> <span class="text-slate-500">· {{ $link->relationship }}</span>
                                <span class="block text-xs text-slate-500 tabular-nums">{{ $link->guardian->phone }}</span></span>
                            <x-badge color="indigo">{{ __('Parent / guardian') }}</x-badge>
                        </li>
                    @endforeach
                    @foreach ($contacts as $contact)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span><span class="font-medium">{{ $contact->full_name }}</span> <span class="text-slate-500">· {{ $contact->relationship }}</span>
                                <span class="block text-xs text-slate-500 tabular-nums">{{ $contact->phone }}@if ($contact->note) · {{ $contact->note }}@endif</span>
                                <span class="block text-xs text-slate-400">{{ __('Added by :name', ['name' => $contact->addedBy?->name ?? __('someone no longer here')]) }}</span></span>
                            @if ($canManage)
                                <form method="POST" action="{{ $removeRoute($contact) }}" data-confirm="{{ __('Remove :name from the pickup list?', ['name' => $contact->full_name]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-xs text-red-700 hover:underline">{{ __('Remove') }}</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                    @if ($guardians->isEmpty() && $contacts->isEmpty())
                        <li class="py-2 text-amber-800">{{ __('Nobody is on the list yet. Check with the office before letting the student leave with anyone.') }}</li>
                    @endif
                </ul>
            </x-panel>

            <x-panel :title="__('Left school early')">
                @forelse ($departures as $d)
                    <div class="border-t border-slate-100 py-2 text-sm first:border-0">
                        <span class="font-medium tabular-nums">{{ $currentSchool->local($d->left_at, 'D M j, H:i') }}</span>
                        · {{ __('with :name', ['name' => $d->collected_by]) }}
                        @unless ($d->on_pickup_list)<x-badge color="amber">{{ __('Not on the list') }}</x-badge>@endunless
                        <span class="block text-xs text-slate-500">{{ $d->reason }}@if ($d->recordedBy?->user) · {{ __('Recorded by :name', ['name' => $d->recordedBy->user->name]) }}@endif</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">{{ __('No early departures recorded.') }}</p>
                @endforelse
            </x-panel>
        </div>

        <div class="space-y-6">
            @if ($canRecord)
                <x-panel :title="__('Record leaving early')">
                    <form method="POST" action="{{ route('school.students.pickup.depart', $student) }}" class="space-y-4">
                        @csrf
                        <x-select :label="__('Collected by')" name="contact" required :placeholder="__('Choose a person')">
                            @foreach ($guardians as $link)
                                <option value="g:{{ $link->id }}" @selected(old('contact') === 'g:'.$link->id)>{{ $link->guardian->full_name }} ({{ $link->relationship }})</option>
                            @endforeach
                            @foreach ($contacts as $contact)
                                <option value="c:{{ $contact->id }}" @selected(old('contact') === 'c:'.$contact->id)>{{ $contact->full_name }} ({{ $contact->relationship }})</option>
                            @endforeach
                            <option value="other" @selected(old('contact') === 'other')>{{ __('Someone not on the list') }}</option>
                        </x-select>
                        <x-field :label="__('Name, if not on the list')" name="other_name" :value="old('other_name')" maxlength="120" />
                        <label class="flex items-start gap-2 text-sm">
                            <input type="checkbox" name="checked" value="1" class="mt-0.5" @checked(old('checked'))>
                            <span>{{ __('I phoned a parent and they agreed') }}<span class="block text-xs text-slate-500">{{ __('Needed when the person is not on the list.') }}</span></span>
                        </label>
                        @error('checked') <p class="text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                        <x-field :label="__('Reason')" name="reason" :value="old('reason')" required maxlength="200" :hint="__('For example: doctor\'s appointment.')" />
                        <x-field :label="__('Time (leave empty for now)')" name="time" type="time" :value="old('time')" />
                        <x-button>{{ __('Record and tell the family') }}</x-button>
                    </form>
                </x-panel>
            @endif

            @if ($canManage)
                <x-panel :title="__('Add someone to the list')">
                    <form method="POST" action="{{ $contactAction }}" class="space-y-4">
                        @csrf
                        <x-field :label="__('Full name')" name="full_name" :value="old('full_name')" required maxlength="120" />
                        <x-field :label="__('Relationship')" name="relationship" :value="old('relationship')" required maxlength="50" :hint="__('For example: aunt, grandfather, school bus driver.')" />
                        <x-field :label="__('Phone')" name="phone" :value="old('phone')" required maxlength="30" />
                        <x-field :label="__('Note (optional)')" name="note" :value="old('note')" maxlength="200" :hint="__('For example: only on Fridays.')" />
                        <x-button>{{ __('Add') }}</x-button>
                    </form>
                </x-panel>
            @endif
        </div>
    </div>
</x-layouts.app>
