<x-layouts.app :title="$assessment->exists ? __('Edit assessment') : __('New assessment')">
    <p class="mb-4 text-sm"><a href="{{ route('school.classes.show', $offering) }}" class="text-indigo-700 hover:underline">← {{ $offering->label() }}</a></p>

    <x-panel class="max-w-3xl">
        <form method="POST" action="{{ $assessment->exists ? route('school.assessments.update', $assessment) : route('school.classes.assessments.store', $offering) }}" class="space-y-4">
            @csrf
            @if ($assessment->exists) @method('PUT') @endif

            <x-field :label="__('Title')" name="title" :value="$assessment->title" maxlength="255" :placeholder="__('Unit 1 test')" required />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-select :label="__('Term')" name="term_id" required>
                    @foreach ($terms as $term)
                        <option value="{{ $term->id }}" @selected((int) old('term_id', $assessment->term_id) === $term->id)>{{ $term->name }}</option>
                    @endforeach
                </x-select>
                <x-select :label="__('Type')" name="assessment_type" required>
                    @foreach (\App\Domains\Assessments\Enums\AssessmentType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(old('assessment_type', $assessment->assessment_type?->value) === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </x-select>
            </div>

            <fieldset>
                <legend class="mb-1 text-sm font-medium text-slate-700">{{ __('How is it taken?') }}</legend>
                @foreach (\App\Domains\Assessments\Enums\AssessmentDelivery::cases() as $delivery)
                    <label class="mb-1 flex items-start gap-2 text-sm">
                        <input type="radio" name="delivery" value="{{ $delivery->value }}" class="mt-1" @checked(old('delivery', $assessment->delivery?->value ?? 'paper') === $delivery->value)>
                        <span><span class="font-medium">{{ $delivery->label() }}</span> <span class="text-slate-500">— {{ $delivery->description() }}</span></span>
                    </label>
                @endforeach
            </fieldset>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-field :label="__('Maximum score (paper)')" name="max_score" type="number" step="0.5" min="0" :value="$assessment->max_score ? (float) $assessment->max_score : null" />
                <x-field :label="__('Weight in the term result (%)')" name="weight" type="number" step="0.5" min="0" max="100" :value="(float) $assessment->weight" required />
                <x-field :label="__('Date / opens at')" name="scheduled_at" type="datetime-local" :value="$school->local($assessment->scheduled_at, 'Y-m-d\TH:i')" />
                <x-field :label="__('Closes at (online quizzes)')" name="closes_at" type="datetime-local" :value="$school->local($assessment->closes_at, 'Y-m-d\TH:i')" />
            </div>
            <fieldset class="space-y-2 rounded-xl border border-slate-200 p-4 text-sm">
                <legend class="px-1 font-medium text-slate-700">{{ __('Online quiz settings') }}</legend>
                <x-field :label="__('Time limit in minutes (leave empty for none)')" name="time_limit_minutes" type="number" min="1" max="600" :value="$assessment->time_limit_minutes" class="sm:w-48" />
                <label class="flex items-center gap-2"><input type="hidden" name="shuffle_questions" value="0"><input type="checkbox" name="shuffle_questions" value="1" @checked(old('shuffle_questions', $assessment->shuffle_questions))> {{ __('Show questions and choices in a different order for each student') }}</label>
                <label class="flex items-center gap-2"><input type="hidden" name="reveal_answers" value="0"><input type="checkbox" name="reveal_answers" value="1" @checked(old('reveal_answers', $assessment->exists ? $assessment->reveal_answers : true))> {{ __('After marks are released, show students the correct answers and explanations') }}</label>
            </fieldset>
            <p class="text-xs text-slate-500">{{ __('An online quiz\'s maximum score is the total of its question points. Weights are relative: the term result is the weighted average of graded assessments.') }}</p>

            <x-button>{{ $assessment->exists ? __('Save changes') : __('Create') }}</x-button>
        </form>
    </x-panel>
</x-layouts.app>
