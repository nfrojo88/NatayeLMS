<x-layouts.app :title="$title" :subtitle="__('Clubs and activities after lessons, and news from their leaders.')">
    @if ($back)
        <p class="mb-4 text-sm"><a href="{{ $back[0] }}" class="text-indigo-700 hover:underline">← {{ $back[1] }}</a></p>
    @endif
    @error('club') <p class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</p> @enderror

    <div class="space-y-4">
        @forelse ($mine as $club)
            <article class="card p-4 text-sm">
                <header class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-semibold text-slate-900">{{ $club->name }}</span>
                    @if ($others !== null)
                        <form method="POST" action="{{ route('learn.clubs.leave', $club) }}" data-confirm="{{ __('Leave :name?', ['name' => $club->name]) }}">
                            @csrf
                            <button class="text-xs text-red-700 hover:underline">{{ __('Leave') }}</button>
                        </form>
                    @endif
                </header>
                <p class="mt-1 text-xs text-slate-500">{{ collect([$club->meets, $club->leader?->user?->name ? __('Led by :name', ['name' => $club->leader->user->name]) : null])->filter()->join(' · ') }}</p>
                @foreach ($club->notices as $notice)
                    <div class="mt-3 rounded-lg bg-slate-50 px-3 py-2">
                        <p class="whitespace-pre-line text-slate-700">{{ $notice->body }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $currentSchool->local($notice->created_at, 'M j, H:i') }}</p>
                    </div>
                @endforeach
            </article>
        @empty
            <x-empty-state icon="user-group" :title="$others === null ? __('Not in any club yet') : __('You are not in a club yet')">{{ $others === null ? __('Clubs the student joins appear here.') : __('Choose one below.') }}</x-empty-state>
        @endforelse
    </div>

    @if ($others !== null && $others->isNotEmpty())
        <h2 class="mb-3 mt-8 text-lg font-semibold">{{ __('Other clubs') }}</h2>
        @unless ($canJoinMore)
            <p class="mb-3 text-sm text-slate-600">{{ __('You can be in :count clubs at once. Leave one to join another.', ['count' => \App\Domains\Activities\Clubs::MAX_PER_STUDENT]) }}</p>
        @endunless
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($others as $club)
                <article class="card flex flex-col p-4 text-sm">
                    <span class="font-semibold text-slate-900">{{ $club->name }}</span>
                    <p class="mt-1 text-xs text-slate-500">{{ collect([$club->meets, $club->leader?->user?->name ? __('Led by :name', ['name' => $club->leader->user->name]) : null])->filter()->join(' · ') }}</p>
                    @if ($club->description)
                        <p class="mt-2 whitespace-pre-line text-slate-700">{{ $club->description }}</p>
                    @endif
                    <div class="mt-3 flex items-center gap-3">
                        @if ($club->isFull())
                            <x-badge color="amber">{{ __('Full') }}</x-badge>
                        @elseif (! $club->open_to_join)
                            <span class="text-xs text-slate-500">{{ __('Ask the club leader to add you.') }}</span>
                        @elseif ($canJoinMore)
                            <form method="POST" action="{{ route('learn.clubs.join', $club) }}">
                                @csrf
                                <x-button>{{ __('Join') }}</x-button>
                            </form>
                        @endif
                        @if ($club->capacity && ! $club->isFull())
                            <span class="text-xs text-slate-500">{{ trans_choice('{1} :count place left|[2,*] :count places left', $club->capacity - $club->members_count) }}</span>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</x-layouts.app>
