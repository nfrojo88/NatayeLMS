<x-layouts.app :title="$course->title" :subtitle="$course->exam_level->label().' · '.$course->subject">
    <p class="mb-4 text-sm"><a href="{{ route('platform.academy.courses.index') }}" class="text-indigo-700 hover:underline">← {{ __('Academy courses') }}</a></p>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __('Lessons') }}</h2>
                @error('lesson') <p class="mb-2 text-sm text-red-700">{{ $message }}</p> @enderror
                <ol class="card divide-y divide-slate-100">
                    @forelse ($lessons as $lesson)
                        <li class="flex flex-wrap items-center justify-between gap-2 p-4 text-sm">
                            <a href="{{ route('platform.academy.lessons.edit', $lesson) }}" class="font-medium text-slate-900 hover:text-indigo-700">{{ $lesson->sequence }}. {{ $lesson->title }}</a>
                            <span class="flex gap-2">
                                @if ($lesson->is_free) <x-badge color="green">{{ __('Free sample') }}</x-badge> @endif
                                <x-badge>{{ $lesson->video_provider?->label() ?? __('No video') }}</x-badge>
                            </span>
                        </li>
                    @empty
                        <li class="p-4 text-sm text-slate-500">{{ __('No lessons yet. Add the first one below.') }}</li>
                    @endforelse
                </ol>
            </section>

            <x-panel :title="__('Add a lesson')">
                <form method="POST" action="{{ route('platform.academy.lessons.store', $course) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @include('platform.academy.lesson-fields', ['lesson' => null])
                    <x-button>{{ __('Add lesson') }}</x-button>
                </form>
            </x-panel>
        </div>

        <div class="space-y-6">
            <x-panel :title="__('Course details')">
                <form method="POST" action="{{ route('platform.academy.courses.update', $course) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    @include('platform.academy.course-fields', ['course' => $course])
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $course->is_published))>
                        {{ __('Published: schools and families can see it') }}
                    </label>
                    @error('is_published') <p class="text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    <x-button>{{ __('Save course') }}</x-button>
                </form>
            </x-panel>
            @unless ($course->is_published)
                <form method="POST" action="{{ route('platform.academy.courses.destroy', $course) }}" data-confirm="{{ __('Delete this course and all its lessons and videos?') }}">
                    @csrf
                    @method('DELETE')
                    <x-button variant="danger" size="sm">{{ __('Delete course') }}</x-button>
                </form>
            @endunless
        </div>
    </div>
</x-layouts.app>
