@php
    $provider = old('video_provider', $video->video_provider?->value ?? 'youtube');
@endphp
<x-layouts.app :title="$video->exists ? __('Edit video') : __('Add video')">
    <p class="mb-6 text-sm">
        <a href="{{ $video->exists ? route('school.videos.show', $video) : route('school.videos.index') }}" class="text-indigo-700 hover:underline">← {{ $video->exists ? $video->title : 'Videos' }}</a>
    </p>

    <x-panel class="max-w-3xl">
        <form method="POST" enctype="multipart/form-data" action="{{ $video->exists ? route('school.videos.update', $video) : route('school.videos.store') }}" class="space-y-4">
            @csrf
            @if ($video->exists) @method('PUT') @endif
            <x-field :label="__('Title')" name="title" :value="$video->title" required />
            <x-textarea :label="__('Description')" name="description" :value="$video->description" rows="3" />

            <fieldset>
                <legend class="mb-1 text-sm font-medium text-slate-700">{{ __('Source') }} <span class="text-red-600">*</span></legend>
                <div class="flex flex-wrap gap-4 text-sm">
                    @foreach (\App\Domains\Video\Enums\VideoProvider::cases() as $case)
                        <label class="flex items-center gap-2">
                            <input type="radio" name="video_provider" value="{{ $case->value }}" @checked($provider === $case->value)
                                onchange="document.querySelectorAll('[data-source]').forEach(el => el.hidden = el.dataset.source !== this.value)">
                            {{ $case === \App\Domains\Video\Enums\VideoProvider::YouTube ? __('YouTube link') : __('Upload a file') }}
                        </label>
                    @endforeach
                </div>
                @error('video_provider') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </fieldset>

            <div data-source="youtube" @if ($provider !== 'youtube') hidden @endif>
                <x-field :label="__('YouTube address')" name="youtube_url" :value="$video->provider_video_id ? 'https://www.youtube.com/watch?v='.$video->provider_video_id : null" placeholder="https://www.youtube.com/watch?v=…" />
                <p class="mt-1 text-xs text-slate-500">{{ __('Played through youtube-nocookie.com. Students\' devices contact YouTube when they press play.') }}</p>
            </div>
            <div data-source="upload" @if ($provider !== 'upload') hidden @endif>
                <x-field :label="__('Video file')" name="file" type="file" accept="video/mp4,video/webm" />
                <p class="mt-1 text-xs text-slate-500">
                    {{ __('MP4 or WebM, up to :size MB.', ['size' => \App\Domains\Video\Actions\SaveVideo::MAX_KILOBYTES / 1024]) }}
                    @if ($video->original_filename) {{ __('Current file: :name. Leave empty to keep it.', ['name' => $video->original_filename]) }} @endif
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-select :label="__('Subject')" name="subject_id" :placeholder="__('None')">
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected(old('subject_id', $video->metadata?->subject_id) == $subject->id)>{{ $subject->name }}</option>
                    @endforeach
                </x-select>
                <x-select :label="__('Grade')" name="grade_id" :placeholder="__('None')">
                    @foreach ($grades as $grade)
                        <option value="{{ $grade->id }}" @selected(old('grade_id', $video->metadata?->grade_id) == $grade->id)>{{ $grade->name }}</option>
                    @endforeach
                </x-select>
                <x-field :label="__('Topic')" name="topic" :value="$video->metadata?->topic" />
                <x-field :label="__('Curriculum reference')" name="curriculum_reference" :value="$video->metadata?->curriculum_reference" :placeholder="__('e.g. G7 Science 2.3')" />
                <x-field :label="__('Language code')" name="language_code" :value="$video->language_code" placeholder="en, am, om…" />
                <x-select :label="__('Who can find it')" name="visibility" required>
                    @foreach (\App\Domains\Video\Enums\VideoVisibility::cases() as $case)
                        <option value="{{ $case->value }}" @selected(old('visibility', $video->visibility?->value ?? 'school') === $case->value)>{{ $case->label() }}</option>
                    @endforeach
                </x-select>
            </div>
            <p class="text-xs text-slate-500">{{ __('"Lessons only" videos do not appear in the library; students see them inside the lessons you add them to.') }}</p>
            <x-button>{{ __('Save video') }}</x-button>
        </form>
    </x-panel>
</x-layouts.app>
