<x-layouts.app :title="__('Class diary · :class', ['class' => $offering->subject->name.' · '.$offering->section->label()])" :subtitle="__('What the class covered each day and the homework. Students of the class and their families can read the last 14 days.')">
    <p class="mb-4 text-sm"><a href="{{ route('school.classes.show', $offering) }}" class="text-indigo-700 hover:underline">← {{ $offering->subject->name }} · {{ $offering->section->label() }}</a></p>

    <div class="grid gap-6 lg:grid-cols-3">
        @if ($canWrite)
            <x-panel :title="$editing ? __('Change the entry') : __('Write today\'s entry')" class="lg:col-span-1">
                <form method="POST" action="{{ route('school.classes.diary.store', $offering) }}" class="space-y-4">
                    @csrf
                    <x-field :label="__('Day')" name="entry_date" type="date" :value="old('entry_date', $editing?->entry_date->toDateString() ?? $today->toDateString())" required />
                    <x-field :label="__('What we covered')" name="topic" :value="old('topic', $editing?->topic)" required :hint="__('For example: Unit 2, adding numbers up to 20.')" />
                    <x-textarea :label="__('Notes (optional)')" name="notes" rows="3" :value="old('notes', $editing?->notes)" />
                    <x-textarea :label="__('Homework (optional)')" name="homework" rows="2" :value="old('homework', $editing?->homework)" :hint="__('Students who were away can catch up from this.')" />
                    <x-button>{{ __('Save') }}</x-button>
                    @if ($editing && request()->filled('date'))
                        <a href="{{ route('school.classes.diary', $offering) }}" class="ml-2 text-sm text-slate-600 hover:underline">{{ __('Cancel') }}</a>
                    @endif
                </form>
                <p class="mt-3 text-xs text-slate-500">{{ __('One entry per day. Saving a day that has an entry changes it. Entries can be written or changed up to :days days back.', ['days' => \App\Domains\Learning\Models\ClassDiaryEntry::EDIT_DAYS]) }}</p>
            </x-panel>
        @endif

        <div @class(['space-y-3', 'lg:col-span-2' => $canWrite, 'lg:col-span-3' => ! $canWrite])>
            @error('entry') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            @if ($canWrite && ! $todayEntry)
                <p class="rounded-xl bg-amber-50 px-4 py-2 text-sm text-amber-900">{{ __('Nothing written for today yet.') }}</p>
            @endif
            @forelse ($entries as $entry)
                <article class="card p-4 text-sm">
                    <header class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 class="font-semibold">{{ $entry->entry_date->translatedFormat('l, M j') }}</h2>
                        <span class="text-xs text-slate-500">{{ $entry->writtenBy?->user?->name }}</span>
                    </header>
                    <p class="mt-1 font-medium text-slate-800">{{ $entry->topic }}</p>
                    @if ($entry->notes)<p class="mt-1 whitespace-pre-line text-slate-600">{{ $entry->notes }}</p>@endif
                    @if ($entry->homework)
                        <p class="mt-2 rounded-lg bg-indigo-50 px-3 py-2 text-indigo-900"><span class="font-semibold">{{ __('Homework') }}:</span> <span class="whitespace-pre-line">{{ $entry->homework }}</span></p>
                    @endif
                    @if ($canWrite && $entry->entry_date->gte($editFrom))
                        <div class="mt-2 flex gap-4 text-xs">
                            <a href="{{ route('school.classes.diary', [$offering, 'date' => $entry->entry_date->toDateString()]) }}" class="text-indigo-700 hover:underline">{{ __('Change') }}</a>
                            <form method="POST" action="{{ route('school.classes.diary.destroy', [$offering, $entry]) }}" data-confirm="{{ __('Delete this diary entry?') }}">
                                @csrf
                                @method('DELETE')
                                <button class="text-red-700 hover:underline">{{ __('Delete') }}</button>
                            </form>
                        </div>
                    @endif
                </article>
            @empty
                <x-empty-state icon="book" :title="__('No diary entries yet')">{{ __('Entries appear here once the class teacher writes them.') }}</x-empty-state>
            @endforelse
            {{ $entries->links() }}
        </div>
    </div>
</x-layouts.app>
