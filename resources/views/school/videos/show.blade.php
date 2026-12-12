<x-layouts.app :title="$video->title">
    <p class="mb-6 text-sm">
        <a href="{{ route('school.videos.index') }}" class="text-indigo-700 hover:underline">← {{ __('Videos') }}</a>
    </p>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            @include('school.videos._player', ['video' => $video, 'progress' => $progress])
            <div>
                <div class="mb-2 flex flex-wrap items-center gap-2">
                    <x-badge :color="$video->status->color()">{{ $video->status->label() }}</x-badge>
                    <x-badge>{{ $video->visibility->label() }}</x-badge>
                    @if ($progress?->completed) <x-badge color="green">{{ __('Watched') }}</x-badge> @endif
                </div>
                <p class="text-sm text-slate-500">
                    {{ collect([$video->metadata?->subject?->name, $video->metadata?->grade?->name, $video->metadata?->topic, $video->metadata?->curriculum_reference, $video->durationLabel(), $video->language_code])->filter()->join(' · ') }}
                </p>
                @if ($video->description)
                    <p class="mt-3 whitespace-pre-line text-slate-700">{{ $video->description }}</p>
                @endif
                @if ($video->status === \App\Domains\Video\Enums\VideoStatus::Blocked && $video->blocked_reason)
                    <p class="mt-3 rounded-md bg-red-50 p-3 text-sm text-red-800">{{ __('Blocked: :reason', ['reason' => $video->blocked_reason]) }}</p>
                @endif
            </div>
        </div>

        <div class="space-y-6">
            @can('manage', $video)
                <x-panel title="Manage">
                    <p class="mb-3 text-sm text-slate-600">Added by {{ $video->creator?->name ?? 'unknown' }} {{ $video->created_at->diffForHumans() }}.</p>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('school.videos.edit', $video) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50">Edit</a>
                        @unless ($video->status === \App\Domains\Video\Enums\VideoStatus::Blocked)
                            <form method="POST" action="{{ route('school.videos.publish', $video) }}">
                                @csrf
                                <input type="hidden" name="publish" value="{{ $video->isPublished() ? 0 : 1 }}">
                                <x-button>{{ $video->isPublished() ? 'Unpublish' : 'Publish' }}</x-button>
                            </form>
                        @endunless
                    </div>
                    @if ($video->lessons->isNotEmpty())
                        <p class="mt-4 text-sm font-medium">Used in lessons</p>
                        <ul class="mt-1 list-disc pl-5 text-sm text-slate-600">
                            @foreach ($video->lessons as $lesson)
                                <li>{{ $lesson->module->course->title }}: {{ $lesson->title }}</li>
                            @endforeach
                        </ul>
                    @else
                        <form method="POST" action="{{ route('school.videos.destroy', $video) }}" class="mt-4" onsubmit="return confirm('Remove this video?')">
                            @csrf @method('DELETE')
                            <button class="text-sm text-red-700 hover:underline">Remove video</button>
                        </form>
                    @endif
                </x-panel>
            @endcan

            @can('moderate', $video)
                <x-panel title="Moderation">
                    @if ($video->status === \App\Domains\Video\Enums\VideoStatus::Blocked)
                        <form method="POST" action="{{ route('school.videos.restore', $video) }}">
                            @csrf
                            <x-button>Restore video</x-button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('school.videos.block', $video) }}" class="space-y-3">
                            @csrf
                            <x-textarea label="Reason for blocking" name="blocked_reason" rows="2" required />
                            <x-button variant="danger">Block video</x-button>
                        </form>
                    @endif
                    @if ($reports->isNotEmpty())
                        <ul class="mt-4 divide-y divide-slate-100 text-sm">
                            @foreach ($reports as $report)
                                <li class="py-2">
                                    <span class="font-medium">{{ $report->reason->label() }}</span>
                                    <span class="text-xs text-slate-500">· {{ $report->reporter?->name }} · {{ $report->created_at->diffForHumans() }} · {{ $report->status }}</span>
                                    @if ($report->details) <p class="text-slate-600">{{ $report->details }}</p> @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-panel>
            @endcan

            @if ($video->isPublished())
                <x-panel :title="__('Report a problem')">
                    @if ($myOpenReport)
                        <p class="text-sm text-slate-600">{{ __('You reported this video. A moderator will review it.') }}</p>
                    @else
                        <form method="POST" action="{{ route('school.videos.report', $video) }}" class="space-y-3">
                            @csrf
                            <x-select :label="__('What is wrong?')" name="reason" required>
                                @foreach (\App\Domains\Video\Enums\ReportReason::cases() as $reason)
                                    <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                                @endforeach
                            </x-select>
                            <x-textarea :label="__('Details (optional)')" name="details" rows="2" />
                            <x-button>{{ __('Send report') }}</x-button>
                        </form>
                    @endif
                </x-panel>
            @endif
        </div>
    </div>
</x-layouts.app>
