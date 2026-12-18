<x-layouts.app :title="__('Access codes')" :subtitle="__('Codes sold on cards or by agents. Each code opens one student plan once.')">
    <p class="mb-4 text-sm"><a href="{{ route('platform.academy.subscriptions.index') }}" class="text-indigo-700 hover:underline">← {{ __('Subscriptions') }}</a></p>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <div class="overflow-x-auto card">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-slate-600">
                        <tr><th class="px-4 py-2">{{ __('Batch') }}</th><th class="px-4 py-2">{{ __('Plan') }}</th><th class="px-4 py-2">{{ __('Used') }}</th><th class="px-4 py-2"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($batches as $batch)
                            <tr>
                                <td class="px-4 py-2 font-medium">{{ $batch->batch }}</td>
                                <td class="px-4 py-2">{{ $plans[$batch->academy_plan_id]?->name ?? '—' }}</td>
                                <td class="px-4 py-2">{{ __(':used of :total', ['used' => $batch->used, 'total' => $batch->total]) }}</td>
                                <td class="px-4 py-2 text-right"><a href="{{ route('platform.academy.codes.print', ['batch' => $batch->batch]) }}" class="text-indigo-700 hover:underline">{{ __('Print') }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-3 text-slate-500">{{ __('No codes yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-panel :title="__('Make codes')">
            <form method="POST" action="{{ route('platform.academy.codes.store') }}" class="space-y-4">
                @csrf
                <x-select :label="__('Student plan')" name="academy_plan_id" required>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->id }}">{{ $plan->name }} · {{ $plan->priceLabel() }}</option>
                    @endforeach
                </x-select>
                <x-field :label="__('How many')" name="count" type="number" min="1" max="{{ \App\Domains\Academy\Academy::MAX_CODES }}" value="20" required />
                <x-field :label="__('Batch name')" name="batch" required maxlength="60" :hint="__('For example: Bole agent, January.')" />
                <x-field :label="__('Use before (optional)')" name="expires_on" type="date" />
                <x-button>{{ __('Make codes') }}</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>
