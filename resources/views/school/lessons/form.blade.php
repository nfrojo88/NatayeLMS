<x-layouts.app :title="$lesson->exists ? $lesson->title : __('New lesson')">
    <p class="mb-6 text-sm">
        <a href="{{ route('school.courses.show', $module->course) }}" class="text-indigo-700 hover:underline">← {{ $module->course->title }}</a>
        <span class="text-slate-500">· {{ $module->title }}</span>
    </p>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
        <x-panel>
            <form method="POST" action="{{ $lesson->exists ? route('school.lessons.update', $lesson) : route('school.lessons.store', $module) }}" class="space-y-4">
                @csrf
                @if ($lesson->exists) @method('PUT') @endif
                <x-field :label="__('Title')" name="title" :value="$lesson->title" required />
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-select :label="__('Type')" name="content_type" required>
                        @foreach (\App\Domains\Learning\Enums\LessonContentType::cases() as $type)
                            <option value="{{ $type->value }}" @selected(old('content_type', $lesson->content_type?->value) === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </x-select>
                    <x-field :label="__('Estimated minutes')" name="estimated_minutes" type="number" min="1" max="600" :value="$lesson->estimated_minutes" />
                    @if ($lesson->exists)
                        <x-field :label="__('Order')" name="sequence" type="number" min="1" :value="$lesson->sequence" required />
                    @endif
                </div>
                <x-select :label="__('Video (required for video lessons)')" name="video_id" :placeholder="__('No video')">
                    @foreach ($videos as $choice)
                        <option value="{{ $choice->id }}" @selected(old('video_id', $lesson->video_id) == $choice->id)>{{ $choice->title }}@unless ($choice->isPublished()) ({{ $choice->status->label() }})@endunless</option>
                    @endforeach
                </x-select>
                <p class="-mt-2 text-xs text-slate-500">{!! __('Choose from published videos in the :library.', ['library' => '<a href="'.e(route('school.videos.index')).'" class="text-indigo-700 hover:underline">'.e(__('school video library')).'</a>']) !!}
                    @can('videos.manage'){!! __('You can also :add.', ['add' => '<a href="'.e(route('school.videos.create')).'" class="text-indigo-700 hover:underline">'.e(__('add a new one')).'</a>']) !!}@endcan</p>
                <x-textarea :label="__('Lesson text')" name="content_body" :value="$lesson->content_body" rows="14"
                    :hint="__('Markdown: # heading, **bold**, *italic*, - list items, [link text](https://…). HTML is removed.')" />
                <x-field :label="__('Link (for link lessons, or extra reading)')" name="external_url" type="url" :value="$lesson->external_url" placeholder="https://" />
                <x-button>{{ __('Save lesson') }}</x-button>
            </form>
        </x-panel>

        @if ($lesson->exists)
            <x-panel id="check" :title="__('Check your understanding (:count)', ['count' => $lesson->questions->count()])" class="scroll-mt-6"
                     :description="__('Short multiple-choice questions at the end of the lesson. Students see right and wrong answers at once, can try again, and complete the lesson with :percent% or more. They do not count towards term results.', ['percent' => \App\Domains\Learning\LessonCheck::PASS_PERCENT])">
                @if ($checkStats['tried'] > 0)
                    <p class="mb-3 rounded-lg bg-slate-50 px-3 py-2 text-sm">{{ __(':tried students tried · :passed passed · average best score :average%', ['tried' => $checkStats['tried'], 'passed' => $checkStats['passed'], 'average' => $checkStats['average']]) }}</p>
                @endif
                <ol class="mb-4 list-decimal space-y-3 pl-5 text-sm">
                    @forelse ($lesson->questions as $question)
                        <li>
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-medium">{{ $question->question_text }}</p>
                                    <ul class="mt-1 text-slate-600">
                                        @foreach ($question->options() as $i => $option)
                                            <li>{{ chr(65 + $i) }}. {{ $option }} @if ($question->correct_option === $i) <x-badge color="green">{{ __('correct') }}</x-badge> @endif</li>
                                        @endforeach
                                    </ul>
                                    @if (filled($question->explanation))<p class="mt-1 text-slate-500">{{ __('Why') }}: {{ $question->explanation }}</p>@endif
                                    @php($stat = $checkStats['questions']->get($question->id))
                                    @if ($stat && $stat['answered'] > 0)
                                        @php($pct = (int) round($stat['correct'] * 100 / $stat['answered']))
                                        <p class="mt-1 text-xs {{ $pct < 50 ? 'font-medium text-red-700' : 'text-slate-500' }}">{{ __(':correct of :answered students answered correctly (:percent%)', ['correct' => $stat['correct'], 'answered' => $stat['answered'], 'percent' => $pct]) }}</p>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('school.lessons.questions.destroy', [$lesson, $question]) }}" data-confirm="{{ __('Remove this question?') }}">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-red-700 hover:underline">{{ __('Remove') }}</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <p class="text-slate-500">{{ __('No questions yet. Two or three questions are enough for students to check they understood.') }}</p>
                    @endforelse
                </ol>

                <form method="POST" action="{{ route('school.lessons.questions.store', $lesson) }}" class="space-y-3 border-t border-slate-100 pt-4">
                    @csrf
                    <h3 class="text-sm font-semibold">{{ __('Add a question') }}</h3>
                    <x-textarea :label="__('Question')" name="question_text" rows="2" required />
                    <fieldset class="rounded-xl border border-slate-200 p-3 text-sm">
                        <legend class="px-1 text-slate-600">{{ __('Choices: tick the correct one') }}</legend>
                        @for ($i = 0; $i < 4; $i++)
                            <label class="mb-1 flex items-center gap-2">
                                <input type="radio" name="correct" value="{{ $i }}" @checked(old('correct') === (string) $i) aria-label="{{ __('Option :letter is correct', ['letter' => chr(65 + $i)]) }}">
                                <input type="text" name="options[{{ $i }}]" value="{{ old("options.$i") }}" placeholder="{{ __('Option :letter', ['letter' => chr(65 + $i)]) }}" class="input w-full px-2 py-1">
                            </label>
                        @endfor
                    </fieldset>
                    <x-textarea :label="__('Explanation shown after answering (optional)')" name="explanation" rows="2" />
                    <x-button>{{ __('Add question') }}</x-button>
                </form>
            </x-panel>
        @endif
        </div>

        <div class="space-y-6">
            @if ($lesson->exists)
                <x-panel :title="__('Publishing')">
                    <p class="mb-3 text-sm text-slate-600">
                        @if ($lesson->is_published)
                            {{ __('Published :time.', ['time' => $lesson->published_at?->diffForHumans()]) }}
                        @else
                            {{ __('Draft: students cannot see it.') }}
                        @endif
                    </p>
                    <form method="POST" action="{{ route('school.lessons.publish', $lesson) }}">
                        @csrf
                        <input type="hidden" name="publish" value="{{ $lesson->is_published ? 0 : 1 }}">
                        <x-button>{{ $lesson->is_published ? __('Unpublish') : __('Publish lesson') }}</x-button>
                    </form>
                    @unless ($lesson->is_published)
                        <p class="mt-2 text-xs text-slate-500">{{ __('Enrolled students are notified the first time a lesson is published in a published module and course.') }}</p>
                    @endunless
                </x-panel>

                <x-panel :title="__('Files')">
                    <ul class="mb-4 divide-y divide-slate-100 text-sm">
                        @forelse ($lesson->resources as $resource)
                            <li class="flex items-center justify-between gap-2 py-2">
                                <a href="{{ \App\Http\Controllers\School\Learning\ResourceController::url($resource) }}" class="text-indigo-700 hover:underline">{{ $resource->title }}</a>
                                <span class="text-xs text-slate-500">{{ $resource->humanSize() }}</span>
                                <form method="POST" action="{{ route('school.lessons.resources.destroy', [$lesson, $resource]) }}">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-red-700 hover:underline">{{ __('Remove') }}</button>
                                </form>
                            </li>
                        @empty
                            <li class="py-2 text-slate-500">{{ __('No files attached.') }}</li>
                        @endforelse
                    </ul>
                    <form method="POST" action="{{ route('school.lessons.resources.store', $lesson) }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <x-field :label="__('File')" name="file" type="file" required />
                        <x-field :label="__('Title (optional)')" name="resource_title" />
                        <p class="text-xs text-slate-500">{{ __('PDF, Office documents, images, audio or MP4 video, up to :size MB.', ['size' => \App\Domains\Learning\Actions\StoreLearningResource::MAX_KILOBYTES / 1024]) }}</p>
                        <x-button>{{ __('Upload') }}</x-button>
                    </form>
                </x-panel>

                <x-panel :title="__('Remove lesson')">
                    <form method="POST" action="{{ route('school.lessons.destroy', $lesson) }}" data-confirm="{{ __('Remove this lesson and its student progress?') }}">
                        @csrf @method('DELETE')
                        <x-button variant="danger">{{ __('Remove lesson') }}</x-button>
                    </form>
                </x-panel>
            @else
                <x-panel :title="__('Next')">
                    <p class="text-sm text-slate-600">{{ __('Save the lesson first. Then you can attach files and publish it.') }}</p>
                </x-panel>
            @endif
        </div>
    </div>
</x-layouts.app>
