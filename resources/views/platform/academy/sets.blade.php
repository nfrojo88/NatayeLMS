<x-layouts.app :title="__('Exam practice')" :subtitle="__('Question sets by topic, timed mock exams and past national exam papers.')">
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-3 lg:col-span-2">
            @forelse ($sets as $set)
                <a href="{{ route('platform.academy.sets.show', $set) }}" class="card block p-4 text-sm hover:border-indigo-300">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-slate-900">{{ $set->title }}</span>
                        <span class="flex gap-2">
                            <x-badge>{{ $set->kind->label() }}</x-badge>
                            @if ($set->is_free) <x-badge color="green">{{ __('Free to try') }}</x-badge> @endif
                            <x-badge :color="$set->is_published ? 'green' : 'amber'">{{ $set->is_published ? __('Published') : __('Draft') }}</x-badge>
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ collect([$set->exam_level->label(), $set->subject, $set->unit, $set->year, trans_choice('{0} no questions yet|{1} :count question|[2,*] :count questions', $set->questions_count), trans_choice('{0} not tried yet|{1} tried :count time|[2,*] tried :count times', $set->attempts_count)])->filter()->join(' · ') }}</p>
                </a>
            @empty
                <x-empty-state icon="check-badge" :title="__('No question sets yet')">{{ __('Create a set, paste its questions, then publish it.') }}</x-empty-state>
            @endforelse
        </div>

        <x-panel :title="__('New question set')">
            <form method="POST" action="{{ route('platform.academy.sets.store') }}" class="space-y-4">
                @csrf
                @include('platform.academy.set-fields', ['set' => null])
                <x-button>{{ __('Create set') }}</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>
