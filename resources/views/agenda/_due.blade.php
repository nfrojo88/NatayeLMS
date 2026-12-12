{{-- Work due soon (Decision #79). $items from Agenda::studentDue; $links: whether the student's own pages can be opened. --}}
@forelse ($items as $item)
    <div class="flex flex-wrap items-baseline gap-x-2 border-t border-slate-100 py-2 text-sm first:border-0">
        <span class="min-w-0 flex-1">
            @if ($links)
                <a href="{{ $item['kind'] === 'quiz' ? route('learn.quizzes.show', $item['id']) : route('learn.assignments.show', $item['id']) }}" class="font-medium text-indigo-700 hover:underline">{{ $item['title'] }}</a>
            @else
                <span class="font-medium">{{ $item['title'] }}</span>
            @endif
            <span class="block text-xs text-slate-500">{{ $item['subject'] }} · {{ $item['kind'] === 'quiz' ? __('Quiz') : __('Assignment') }}</span>
        </span>
        @if ($item['overdue'])
            <x-badge color="red">{{ __('Overdue since :date', ['date' => $currentSchool->local($item['due'], 'M j')]) }}</x-badge>
        @elseif ($item['due'])
            <x-badge :color="now()->diffInHours($item['due']) < 48 ? 'amber' : 'slate'">{{ ($item['kind'] === 'quiz' ? __('Closes :date', ['date' => $currentSchool->local($item['due'], 'D M j, H:i')]) : __('Due :date', ['date' => $currentSchool->local($item['due'], 'D M j, H:i')])) }}</x-badge>
        @else
            <x-badge color="green">{{ __('Open now') }}</x-badge>
        @endif
    </div>
@empty
    <p class="text-sm text-slate-500">{{ __('Nothing due in the next :days days.', ['days' => \App\Domains\Academics\Agenda::DAYS_AHEAD]) }}</p>
@endforelse
