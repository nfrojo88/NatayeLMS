<x-layouts.app :title="__('Videos')">
    <div class="mb-6 flex flex-wrap items-center gap-4 text-sm">
        @can('videos.manage')
            <a href="{{ route('school.videos.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-700">{{ __('Add video') }}</a>
            <a href="{{ route('school.videos.index', ['mine' => 1]) }}" class="text-indigo-700 hover:underline">{{ __('My videos') }}</a>
        @endcan
        @can('videos.moderate')
            <a href="{{ route('school.videos.moderation') }}" class="text-indigo-700 hover:underline">
                {{ __('Moderation') }} @if ($openReports) <x-badge color="amber">{{ __(':count open', ['count' => $openReports]) }}</x-badge> @endif
            </a>
        @endcan
    </div>

    <form method="GET" class="mb-6 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-4">
        <x-field :label="__('Search')" name="q" :value="$filters['q'] ?? null" :placeholder="__('Title or topic')" />
        <x-select :label="__('Subject')" name="subject" :placeholder="__('All subjects')">
            @foreach ($subjects as $subject)
                <option value="{{ $subject->id }}" @selected(($filters['subject'] ?? null) == $subject->id)>{{ $subject->name }}</option>
            @endforeach
        </x-select>
        <x-select :label="__('Grade')" name="grade" :placeholder="__('All grades')">
            @foreach ($grades as $grade)
                <option value="{{ $grade->id }}" @selected(($filters['grade'] ?? null) == $grade->id)>{{ $grade->name }}</option>
            @endforeach
        </x-select>
        <div class="flex items-end gap-3">
            @if (request()->boolean('mine')) <input type="hidden" name="mine" value="1"> @endif
            <x-button>{{ __('Filter') }}</x-button>
            <a href="{{ route('school.videos.index') }}" class="text-sm text-slate-600 hover:underline">{{ __('Clear') }}</a>
        </div>
    </form>

    @if ($videos->isEmpty())
        <x-empty-state :title="__('No videos found')">
            @can('videos.manage') {{ __('Add a video from a file or a YouTube link.') }} @else {{ __('Videos your school adds will appear here.') }} @endcan
        </x-empty-state>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($videos as $video)
                <a href="{{ route('school.videos.show', $video) }}" class="block rounded-xl border border-slate-200 bg-white p-4 hover:border-indigo-300">
                    <div class="mb-2 flex flex-wrap items-center gap-2">
                        @unless ($video->isPublished())
                            <x-badge :color="$video->status->color()">{{ $video->status->label() }}</x-badge>
                        @endunless
                        <x-badge>{{ $video->video_provider === \App\Domains\Video\Enums\VideoProvider::YouTube ? 'YouTube' : __('Upload') }}</x-badge>
                        @if ($video->visibility === \App\Domains\Video\Enums\VideoVisibility::Private)
                            <x-badge color="indigo">{{ __('Lessons only') }}</x-badge>
                        @endif
                        @if ($watched->get($video->id)?->completed)
                            <x-badge color="green">{{ __('Watched') }}</x-badge>
                        @endif
                    </div>
                    <h2 class="font-semibold">{{ $video->title }}</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ collect([$video->metadata?->subject?->name, $video->metadata?->grade?->name, $video->metadata?->topic, $video->durationLabel()])->filter()->join(' · ') }}
                    </p>
                    @if ($video->description)
                        <p class="mt-2 text-sm text-slate-600">{{ Str::limit($video->description, 120) }}</p>
                    @endif
                </a>
            @endforeach
        </div>
        <div class="mt-4">{{ $videos->links() }}</div>
    @endif
</x-layouts.app>
