<x-layouts.app :title="$lesson->exists ? $lesson->title : __('New lesson')">
    <p class="mb-6 text-sm">
        <a href="{{ route('school.courses.show', $module->course) }}" class="text-indigo-700 hover:underline">← {{ $module->course->title }}</a>
        <span class="text-slate-500">· {{ $module->title }}</span>
    </p>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-panel class="lg:col-span-2">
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
                    <form method="POST" action="{{ route('school.lessons.destroy', $lesson) }}" onsubmit="return confirm(@js(__('Remove this lesson and its student progress?')))">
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
