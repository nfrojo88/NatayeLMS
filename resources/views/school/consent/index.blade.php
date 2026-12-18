<x-layouts.app :title="__('Permission slips')" :subtitle="__('Ask families for permission for a trip or event. Parents answer yes or no from their child\'s page, and you see who has answered.')">
    <div class="grid gap-6 lg:grid-cols-3">
        @if ($sections->isNotEmpty())
            <x-panel :title="__('New permission slip')" class="lg:col-span-1">
                <form method="POST" action="{{ route('school.consent.store') }}" class="space-y-4">
                    @csrf
                    <x-field :label="__('Title')" name="title" :value="old('title')" required maxlength="150" :hint="__('For example: Visit to the National Museum')" />
                    <x-textarea :label="__('Details for families')" name="details" rows="4" :value="old('details')" required maxlength="2000" :hint="__('Where, when you leave and return, what to bring, the cost if any.')" />
                    <div class="grid grid-cols-2 gap-3">
                        <x-field :label="__('Date of the trip or event')" name="event_date" type="date" :value="old('event_date')" required />
                        <x-field :label="__('Reply by')" name="respond_by" type="date" :value="old('respond_by')" required />
                    </div>
                    <fieldset>
                        <legend class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('Classes') }} <span class="text-red-600" aria-hidden="true">*</span></legend>
                        <div class="grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
                            @foreach ($sections as $section)
                                <label class="flex items-center gap-2">
                                    <input type="checkbox" name="section_ids[]" value="{{ $section->id }}" @checked(in_array($section->id, array_map('intval', old('section_ids', [])), true))>
                                    {{ $section->label() }}
                                </label>
                            @endforeach
                        </div>
                        @error('section_ids') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                    </fieldset>
                    <x-button>{{ __('Send to families') }}</x-button>
                    <p class="text-xs text-slate-500">{{ __('Every verified parent of the students in these classes is notified.') }}</p>
                </form>
            </x-panel>
        @endif

        <div @class(['space-y-3', 'lg:col-span-2' => $sections->isNotEmpty(), 'lg:col-span-3' => $sections->isEmpty()])>
            @forelse ($requests as $consent)
                @php($total = $totals[$consent->id])
                @php($waiting = max(0, $total - $consent->agreed_count - $consent->declined_count))
                <a href="{{ route('school.consent.show', $consent) }}" class="card block p-4 text-sm hover:border-indigo-300">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-slate-900">{{ $consent->title }}</span>
                        @if ($consent->isOpen($today))
                            <x-badge color="indigo">{{ __('Open until :date', ['date' => $consent->respond_by->translatedFormat('M j')]) }}</x-badge>
                        @else
                            <x-badge>{{ __('Closed') }}</x-badge>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ $consent->event_date->translatedFormat('l, M j, Y') }} · {{ $consent->sections->map->label()->join(', ') }}</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <x-badge color="green">{{ __(':count yes', ['count' => $consent->agreed_count]) }}</x-badge>
                        <x-badge color="red">{{ __(':count no', ['count' => $consent->declined_count]) }}</x-badge>
                        <x-badge color="amber">{{ __(':count waiting', ['count' => $waiting]) }}</x-badge>
                    </div>
                </a>
            @empty
                <x-empty-state icon="document" :title="__('No permission slips yet')">{{ __('Send one before a trip or event that needs a parent\'s agreement.') }}</x-empty-state>
            @endforelse
        </div>
    </div>
</x-layouts.app>
