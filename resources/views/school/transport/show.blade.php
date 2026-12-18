<x-layouts.app :title="$route->name" :subtitle="collect([$route->vehicle, $route->driver_name ? __('Driver: :name', ['name' => $route->driver_name]) . ($route->driver_phone ? ' · ' . $route->driver_phone : '') : null])->filter()->join(' · ')">
    <div class="mb-4 flex flex-wrap gap-4 text-sm">
        <a href="{{ route('school.transport.index') }}" class="text-indigo-700 hover:underline">← {{ __('School buses') }}</a>
        <a href="{{ route('school.transport.print', $route) }}" class="text-indigo-700 hover:underline">{{ __('Print route list') }}</a>
    </div>
    @error('route') <p class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</p> @enderror

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-panel :title="__('Stops')">
                <ol class="mb-4 divide-y divide-slate-100 text-sm">
                    @forelse ($route->stops as $stop)
                        <li class="flex items-center justify-between gap-2 py-2">
                            <span>
                                <span class="font-medium">{{ $loop->iteration }}. {{ $stop->name }}</span>
                                <span class="block text-xs text-slate-500">{{ collect([$stop->morning_time ? __('Pick-up :time', ['time' => $stop->morning_time]) : null, $stop->afternoon_time ? __('Drop-off :time', ['time' => $stop->afternoon_time]) : null])->filter()->join(' · ') }}</span>
                            </span>
                            <form method="POST" action="{{ route('school.transport.stops.destroy', [$route, $stop]) }}" data-confirm="{{ __('Remove the stop :name?', ['name' => $stop->name]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="text-xs text-red-700 hover:underline">{{ __('Remove') }}</button>
                            </form>
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">{{ __('No stops yet.') }}</li>
                    @endforelse
                </ol>
                <form method="POST" action="{{ route('school.transport.stops.store', $route) }}" class="grid gap-3 sm:grid-cols-4">
                    @csrf
                    <div class="sm:col-span-2"><x-field :label="__('Stop name')" name="name" required maxlength="100" :hint="__('Stops are listed in the order you add them.')" /></div>
                    <x-field :label="__('Morning pick-up')" name="morning_time" type="time" />
                    <x-field :label="__('Afternoon drop-off')" name="afternoon_time" type="time" />
                    <div><x-button>{{ __('Add stop') }}</x-button></div>
                </form>
            </x-panel>

            <x-panel :title="$route->seats ? __('Students (:count of :seats seats)', ['count' => $route->riders_count, 'seats' => $route->seats]) : __('Students (:count)', ['count' => $route->riders_count])">
                <form method="POST" action="{{ route('school.transport.riders.store', $route) }}" class="mb-4 flex flex-wrap items-start gap-3">
                    @csrf
                    <x-field :label="__('Admission number')" name="admission_number" required maxlength="50" :hint="__('A student on another route moves to this one.')" />
                    <x-select :label="__('Stop')" name="bus_stop_id" :placeholder="__('Not chosen yet')">
                        @foreach ($route->stops as $stop)
                            <option value="{{ $stop->id }}" @selected((int) old('bus_stop_id') === $stop->id)>{{ $stop->name }}</option>
                        @endforeach
                    </x-select>
                    <div class="pt-7"><x-button>{{ __('Add student') }}</x-button></div>
                </form>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($riders as $rider)
                        <li class="flex items-center justify-between gap-2 py-2">
                            <span>
                                <span class="font-medium">{{ $rider->student->fullName() }}</span>
                                <span class="block text-xs text-slate-500">{{ collect([$rider->student->admission_number, $rider->student->activeEnrollment?->section?->label(), $rider->stop?->name ?? __('No stop chosen')])->filter()->join(' · ') }}</span>
                            </span>
                            <form method="POST" action="{{ route('school.transport.riders.destroy', [$route, $rider]) }}" data-confirm="{{ __('Take :name off this bus?', ['name' => $rider->student->fullName()]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="text-xs text-red-700 hover:underline">{{ __('Remove') }}</button>
                            </form>
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">{{ __('No students on this route yet.') }}</li>
                    @endforelse
                </ul>
            </x-panel>
        </div>

        <div class="space-y-6">
            <x-panel :title="__('Message the families')">
                <form method="POST" action="{{ route('school.transport.notices.store', $route) }}" class="space-y-3">
                    @csrf
                    <x-textarea :label="__('Message')" name="body" rows="3" required maxlength="500" :hint="__('For example: the bus is 20 minutes late this morning.')" />
                    <x-button>{{ __('Send now') }}</x-button>
                </form>
                <ul class="mt-4 divide-y divide-slate-100 text-sm">
                    @foreach ($notices as $notice)
                        <li class="py-2">
                            <p class="text-slate-700">{{ $notice->body }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $currentSchool->local($notice->created_at, 'M j, H:i') }}@if ($notice->postedBy?->user) · {{ $notice->postedBy->user->name }}@endif</p>
                        </li>
                    @endforeach
                </ul>
            </x-panel>

            <x-panel :title="__('Edit route')">
                <form method="POST" action="{{ route('school.transport.update', $route) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    @include('school.transport.fields', ['route' => $route])
                    <x-button>{{ __('Save') }}</x-button>
                </form>
            </x-panel>
            <form method="POST" action="{{ route('school.transport.destroy', $route) }}" data-confirm="{{ __('Delete :name?', ['name' => $route->name]) }}">
                @csrf
                @method('DELETE')
                <button class="text-sm text-red-700 hover:underline">{{ __('Delete route') }}</button>
            </form>
        </div>
    </div>
</x-layouts.app>
