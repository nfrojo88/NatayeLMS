<x-layouts.app :title="$lesson->exists ? $lesson->title : 'New lesson'">
    <p class="mb-6 text-sm">
        <a href="{{ route('school.courses.show', $module->course) }}" class="text-indigo-700 hover:underline">← {{ $module->course->title }}</a>
        <span class="text-slate-500">· {{ $module->title }}</span>
    </p>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-panel class="lg:col-span-2">
            <form method="POST" action="{{ $lesson->exists ? route('school.lessons.update', $lesson) : route('school.lessons.store', $module) }}" class="space-y-4">
                @csrf
                @if ($lesson->exists) @method('PUT') @endif
                <x-field label="Title" name="title" :value="$lesson->title" required />
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-select label="Type" name="content_type" required>
                        @foreach (\App\Domains\Learning\Enums\LessonContentType::cases() as $type)
                            <option value="{{ $type->value }}" @selected(old('content_type', $lesson->content_type?->value) === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </x-select>
                    <x-field label="Estimated minutes" name="estimated_minutes" type="number" min="1" max="600" :value="$lesson->estimated_minutes" />
                    @if ($lesson->exists)
                        <x-field label="Order" name="sequence" type="number" min="1" :value="$lesson->sequence" required />
                    @endif
                </div>
                <x-select label="Video (required for video lessons)" name="video_id" placeholder="No video">
                    @foreach ($videos as $choice)
                        <option value="{{ $choice->id }}" @selected(old('video_id', $lesson->video_id) == $choice->id)>{{ $choice->title }}@unless ($choice->isPublished()) ({{ $choice->status->label() }})@endunless</option>
                    @endforeach
                </x-select>
                <p class="-mt-2 text-xs text-slate-500">Choose from published videos in the <a href="{{ route('school.videos.index') }}" class="text-indigo-700 hover:underline">school video library</a>@can('videos.manage'), or <a href="{{ route('school.videos.create') }}" class="text-indigo-700 hover:underline">add a new one</a>@endcan.</p>
                <x-textarea label="Lesson text" name="content_body" :value="$lesson->content_body" rows="14"
                    hint="Markdown: # heading, **bold**, *italic*, - list items, [link text](https://…). HTML is removed." />
                <x-field label="Link (for link lessons, or extra reading)" name="external_url" type="url" :value="$lesson->external_url" placeholder="https://" />
                <x-button>Save lesson</x-button>
            </form>
        </x-panel>

        <div class="space-y-6">
            @if ($lesson->exists)
                <x-panel title="Publishing">
                    <p class="mb-3 text-sm text-slate-600">
                        @if ($lesson->is_published)
                            Published {{ $lesson->published_at?->diffForHumans() }}.
                        @else
                            Draft: students cannot see it.
                        @endif
                    </p>
                    <form method="POST" action="{{ route('school.lessons.publish', $lesson) }}">
                        @csrf
                        <input type="hidden" name="publish" value="{{ $lesson->is_published ? 0 : 1 }}">
                        <x-button>{{ $lesson->is_published ? 'Unpublish' : 'Publish lesson' }}</x-button>
                    </form>
                    @unless ($lesson->is_published)
                        <p class="mt-2 text-xs text-slate-500">Enrolled students are notified the first time a lesson is published in a published module and course.</p>
                    @endunless
                </x-panel>

                <x-panel title="Files">
                    <ul class="mb-4 divide-y divide-slate-100 text-sm">
                        @forelse ($lesson->resources as $resource)
                            <li class="flex items-center justify-between gap-2 py-2">
                                <a href="{{ \App\Http\Controllers\School\Learning\ResourceController::url($resource) }}" class="text-indigo-700 hover:underline">{{ $resource->title }}</a>
                                <span class="text-xs text-slate-500">{{ $resource->humanSize() }}</span>
                                <form method="POST" action="{{ route('school.lessons.resources.destroy', [$lesson, $resource]) }}">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-red-700 hover:underline">Remove</button>
                                </form>
                            </li>
                        @empty
                            <li class="py-2 text-slate-500">No files attached.</li>
                        @endforelse
                    </ul>
                    <form method="POST" action="{{ route('school.lessons.resources.store', $lesson) }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <x-field label="File" name="file" type="file" required />
                        <x-field label="Title (optional)" name="resource_title" />
                        <p class="text-xs text-slate-500">PDF, Office documents, images, audio or MP4 video, up to {{ \App\Domains\Learning\Actions\StoreLearningResource::MAX_KILOBYTES / 1024 }} MB.</p>
                        <x-button>Upload</x-button>
                    </form>
                </x-panel>

                <x-panel title="Remove lesson">
                    <form method="POST" action="{{ route('school.lessons.destroy', $lesson) }}" onsubmit="return confirm('Remove this lesson and its student progress?')">
                        @csrf @method('DELETE')
                        <x-button variant="danger">Remove lesson</x-button>
                    </form>
                </x-panel>
            @else
                <x-panel title="Next">
                    <p class="text-sm text-slate-600">Save the lesson first. Then you can attach files and publish it.</p>
                </x-panel>
            @endif
        </div>
    </div>
</x-layouts.app>
