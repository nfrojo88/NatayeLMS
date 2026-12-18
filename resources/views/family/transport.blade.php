<x-layouts.app :title="__('School bus · :name', ['name' => $student->first_name])" :subtitle="__('The route, stop and times, who to call, and news about the bus.')">
    <p class="mb-4 text-sm"><a href="{{ route('family.show', $student) }}" class="text-indigo-700 hover:underline">← {{ $student->fullName() }}</a></p>

    @if ($rider === null)
        <x-empty-state icon="truck" :title="__(':name does not take a school bus', ['name' => $student->first_name])">{{ __('If your child should take a school bus, contact the school office.') }}</x-empty-state>
    @else
        <div class="grid gap-6 lg:grid-cols-2">
            <x-panel :title="$rider->route->name">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500">{{ __('Stop') }}</dt>
                        <dd class="font-medium">{{ $rider->stop?->name ?? __('The school will tell you the stop.') }}</dd>
                    </div>
                    @if ($rider->stop?->morning_time || $rider->stop?->afternoon_time)
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <dt class="text-xs text-slate-500">{{ __('Morning pick-up') }}</dt>
                                <dd class="text-lg font-semibold tabular-nums">{{ $rider->stop->morning_time ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500">{{ __('Afternoon drop-off') }}</dt>
                                <dd class="text-lg font-semibold tabular-nums">{{ $rider->stop->afternoon_time ?? '—' }}</dd>
                            </div>
                        </div>
                    @endif
                    @if ($rider->route->vehicle)
                        <div>
                            <dt class="text-xs text-slate-500">{{ __('Vehicle') }}</dt>
                            <dd>{{ $rider->route->vehicle }}</dd>
                        </div>
                    @endif
                    @foreach ([[__('Driver'), $rider->route->driver_name, $rider->route->driver_phone], [__('Bus assistant'), $rider->route->assistant_name, $rider->route->assistant_phone]] as [$label, $name, $phone])
                        @if ($name || $phone)
                            <div>
                                <dt class="text-xs text-slate-500">{{ $label }}</dt>
                                <dd>{{ $name }}@if ($phone) · <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="text-indigo-700 hover:underline tabular-nums">{{ $phone }}</a>@endif</dd>
                            </div>
                        @endif
                    @endforeach
                </dl>
            </x-panel>

            <x-panel :title="__('News about the bus')">
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($notices as $notice)
                        <li class="py-2">
                            <p class="text-slate-700">{{ $notice->body }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $currentSchool->local($notice->created_at, 'D, M j, H:i') }}</p>
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">{{ __('No news yet. Messages about this bus appear here and as notifications.') }}</li>
                    @endforelse
                </ul>
            </x-panel>
        </div>
    @endif
</x-layouts.app>
