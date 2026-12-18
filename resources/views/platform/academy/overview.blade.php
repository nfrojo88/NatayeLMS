<x-layouts.app :title="__('Academy overview')" :subtitle="__('Subscriptions, learners and how the courses and practice questions are used.')">
    <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @include('academy._stat', ['label' => __('Schools subscribed'), 'value' => number_format($activeSchools)])
        @include('academy._stat', ['label' => __('Students subscribed'), 'value' => number_format($activeStudents), 'hint' => __('Own or family subscriptions')])
        @include('academy._stat', ['label' => __('Learners this week'), 'value' => number_format($learners), 'hint' => __('Watched a lesson or practised in the last 7 days')])
        <a href="{{ route('platform.academy.subscriptions.index') }}" class="card block p-4 hover:border-indigo-300">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ __('Payment requests waiting') }}</p>
            <p @class(['mt-1 text-2xl font-bold', 'text-amber-700' => $pending > 0, 'text-slate-900' => $pending === 0])>{{ $pending }}</p>
            <p class="mt-0.5 text-xs text-indigo-700">{{ __('Subscriptions') }} →</p>
        </a>
        @include('academy._stat', ['label' => __('Started in :month', ['month' => $month]), 'value' => number_format($startedThisMonth), 'hint' => __('New and renewed subscriptions')])
        @include('academy._stat', ['label' => __('Value in :month', ['month' => $month]), 'value' => __(':amount Birr', ['amount' => number_format($valueThisMonth)]), 'hint' => __('At list price, codes included')])
        @include('academy._stat', ['label' => __('Codes used in :month', ['month' => $month]), 'value' => number_format($codesUsedThisMonth)])
        @include('academy._stat', ['label' => __('Codes not yet used'), 'value' => number_format($codesUnused), 'hint' => __('Printed cards still to be sold or used')])
    </div>

    <x-panel class="mb-6" :title="__('National exam dates')" :description="__('Students count down to these. Leave a date empty until it is announced.')">
        <form method="POST" action="{{ route('platform.academy.exam-dates.update') }}">
            @csrf
            @method('PUT')
            <div class="grid gap-4 md:grid-cols-3">
                @foreach (\App\Domains\Academy\Enums\ExamLevel::cases() as $level)
                    @php($date = $examDates[$level->value] ?? null)
                    <fieldset class="space-y-2 rounded-xl border border-slate-200 p-3">
                        <legend class="px-1 text-sm font-semibold text-slate-800">{{ $level->label() }}</legend>
                        <x-field :label="__('Starts on')" name="dates[{{ $level->value }}][exam_on]" type="date" :value="old('dates.'.$level->value.'.exam_on', $date?->exam_on?->toDateString())" />
                        <x-field :label="__('Note (optional)')" name="dates[{{ $level->value }}][label]" :value="old('dates.'.$level->value.'.label', $date?->label)" maxlength="120" />
                    </fieldset>
                @endforeach
            </div>
            <div class="mt-4 flex justify-end"><x-button>{{ __('Save exam dates') }}</x-button></div>
        </form>
    </x-panel>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-panel :title="__('Ending in the next :count days', ['count' => $endingDays])" :description="__('Not yet renewed. A reminder goes out a week before the end.')">
            @forelse ($ending as $sub)
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 py-2.5 text-sm last:border-0">
                    <span>
                        <span class="font-medium text-slate-900">{{ $sub->audience === \App\Domains\Academy\Enums\Audience::School ? $sub->school?->name : $sub->user?->name }}</span>
                        <span class="block text-xs text-slate-500">{{ $sub->plan->name }}@if ($sub->reminded_at) · {{ __('Reminded') }}@endif</span>
                    </span>
                    <x-badge color="amber">{{ $sub->ends_on->translatedFormat('M j') }}</x-badge>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('No subscriptions end soon.') }}</p>
            @endforelse
        </x-panel>

        <x-panel :title="__('Hardest questions')" :description="__('Fewest right answers, from questions answered at least :count times.', ['count' => \App\Http\Controllers\Platform\AcademyOverviewController::HARD_MIN_ANSWERS])">
            @forelse ($hard as $row)
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 py-2.5 text-sm last:border-0">
                    <span class="min-w-0">
                        <a href="{{ route('platform.academy.questions.edit', $row['question']) }}" class="font-medium text-indigo-700 hover:underline">{{ \Illuminate\Support\Str::limit(strip_tags($row['question']->body), 90) }}</a>
                        <span class="block text-xs text-slate-500">{{ $row['question']->set->title }} · {{ trans_choice('{1} :count answer|[2,*] :count answers', $row['answers']) }}</span>
                    </span>
                    <x-badge :color="$row['percent'] < 50 ? 'red' : 'amber'">{{ __(':percent% right', ['percent' => $row['percent']]) }}</x-badge>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('Not enough answers yet.') }}</p>
            @endforelse
        </x-panel>

        <x-panel :title="__('Most practised (last 30 days)')">
            @forelse ($setUse as $row)
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 py-2.5 text-sm last:border-0">
                    <span>
                        <a href="{{ route('platform.academy.sets.show', $row['set']) }}" class="font-medium text-indigo-700 hover:underline">{{ $row['set']->title }}</a>
                        <span class="block text-xs text-slate-500">{{ trans_choice('{1} :count attempt|[2,*] :count attempts', $row['attempts']) }} · {{ trans_choice('{1} :count student|[2,*] :count students', $row['students']) }}</span>
                    </span>
                    <span class="text-xs text-slate-600">{{ __('Average :percent%', ['percent' => $row['average']]) }}</span>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('No practice in the last 30 days.') }}</p>
            @endforelse
        </x-panel>

        <x-panel :title="__('Most watched courses (last 30 days)')">
            @forelse ($courseUse as $row)
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 py-2.5 text-sm last:border-0">
                    <a href="{{ route('platform.academy.courses.show', $row['course']) }}" class="font-medium text-indigo-700 hover:underline">{{ $row['course']->title }}</a>
                    <span class="text-xs text-slate-600">{{ trans_choice('{1} :count lesson finished|[2,*] :count lessons finished', $row['lessons']) }} · {{ trans_choice('{1} :count student|[2,*] :count students', $row['students']) }}</span>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('No lessons finished in the last 30 days.') }}</p>
            @endforelse
        </x-panel>
    </div>
</x-layouts.app>
