<x-layouts.app :title="__('Visitors')" :subtitle="__('Sign visitors in when they arrive and out when they leave, so the school always knows who is on site.')">
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-panel :title="__('On site now (:count)', ['count' => $onSite->count()])">
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($onSite as $visitor)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span>
                                <span class="font-medium">{{ $visitor->full_name }}</span>
                                @if ($visitor->badge) <x-badge color="indigo">{{ __('Badge :badge', ['badge' => $visitor->badge]) }}</x-badge> @endif
                                @unless ($visitor->id_checked) <x-badge color="amber">{{ __('ID not checked') }}</x-badge> @endunless
                                <span class="block text-xs text-slate-500">{{ collect([$visitor->organisation, $visitor->purpose->label(), $visitor->seeing() ? __('to see :name', ['name' => $visitor->seeing()]) : null, __('since :time', ['time' => $currentSchool->local($visitor->signed_in_at, 'H:i')])])->filter()->join(' · ') }}</span>
                            </span>
                            <form method="POST" action="{{ route('school.visitors.sign-out', $visitor) }}">
                                @csrf
                                <x-button size="sm" variant="secondary">{{ __('Sign out') }}</x-button>
                            </form>
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">{{ __('No visitors on site.') }}</li>
                    @endforelse
                </ul>
                @if ($onSite->count() > 1)
                    <form method="POST" action="{{ route('school.visitors.sign-out-all') }}" class="mt-3" data-confirm="{{ __('Sign out everyone still on the list? Use this at the end of the day.') }}">
                        @csrf
                        <button class="text-xs text-red-700 hover:underline">{{ __('Sign out everyone') }}</button>
                    </form>
                @endif
            </x-panel>

            <x-panel :title="$isToday ? __('Today\'s log') : __('Log for :date', ['date' => \Carbon\CarbonImmutable::parse($date)->translatedFormat('D, M j, Y')])">
                <form method="GET" class="mb-3 flex flex-wrap items-end gap-3 text-sm">
                    <x-field :label="__('Day')" name="date" type="date" :value="$date" />
                    <x-button variant="secondary">{{ __('Show') }}</x-button>
                    <a href="{{ route('school.visitors.print', ['date' => $date]) }}" class="pb-2 text-indigo-700 hover:underline">{{ __('Print this day') }}</a>
                </form>
                @if ($log->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('No visitors on this day.') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="py-2 pr-3">{{ __('In') }}</th>
                                    <th class="py-2 pr-3">{{ __('Out') }}</th>
                                    <th class="py-2 pr-3">{{ __('Visitor') }}</th>
                                    <th class="py-2">{{ __('Visiting') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($log as $visitor)
                                    <tr class="align-top">
                                        <td class="py-2 pr-3 tabular-nums">{{ $currentSchool->local($visitor->signed_in_at, 'H:i') }}</td>
                                        <td class="py-2 pr-3 tabular-nums">{{ $visitor->signed_out_at ? $currentSchool->local($visitor->signed_out_at, 'H:i') : '—' }}</td>
                                        <td class="py-2 pr-3">{{ $visitor->full_name }}<span class="block text-xs text-slate-500">{{ collect([$visitor->organisation, $visitor->phone])->filter()->join(' · ') }}</span></td>
                                        <td class="py-2">{{ $visitor->seeing() ?? '—' }}<span class="block text-xs text-slate-500">{{ $visitor->purpose->label() }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-panel>
        </div>

        <x-panel :title="__('Sign a visitor in')">
            <form method="POST" action="{{ route('school.visitors.store') }}" class="space-y-4">
                @csrf
                <x-field :label="__('Full name')" name="full_name" required maxlength="120" />
                <x-field :label="__('Phone (optional)')" name="phone" maxlength="30" />
                <x-field :label="__('Company or organisation (optional)')" name="organisation" maxlength="120" />
                <x-select :label="__('Reason for the visit')" name="purpose" required>
                    @foreach (\App\Domains\Visitors\Enums\VisitPurpose::cases() as $purpose)
                        <option value="{{ $purpose->value }}" @selected(old('purpose') === $purpose->value)>{{ $purpose->label() }}</option>
                    @endforeach
                </x-select>
                <x-select :label="__('Here to see')" name="host_membership_id" :placeholder="__('Not a member of staff')">
                    @foreach ($hosts as $host)
                        <option value="{{ $host->id }}" @selected((int) old('host_membership_id') === $host->id)>{{ $host->user->name }}</option>
                    @endforeach
                </x-select>
                <x-field :label="__('Or who or where (optional)')" name="visiting" maxlength="120" :hint="__('For example: the finance office, Grade 3 classroom.')" />
                <x-field :label="__('Badge number (optional)')" name="badge" maxlength="20" />
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="id_checked" value="1" @checked(old('id_checked'))>
                    {{ __('I checked their ID card') }}
                </label>
                <x-field :label="__('Note (optional)')" name="note" maxlength="200" />
                <x-button>{{ __('Sign in') }}</x-button>
                <p class="text-xs text-slate-500">{{ __('The member of staff they are here to see gets a notification.') }}</p>
            </form>
        </x-panel>
    </div>
</x-layouts.app>
