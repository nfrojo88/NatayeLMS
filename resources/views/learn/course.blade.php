<x-layouts.app :title="$course->title">
    <p class="mb-4 text-sm"><a href="{{ route('learn.index') }}" class="text-indigo-700 hover:underline">← {{ __('My learning') }}</a></p>
    @if ($course->description)
        <p class="mb-6 max-w-3xl text-slate-700">{{ $course->description }}</p>
    @endif

    @if ($next)
        <a href="{{ route('learn.lessons.show', $next) }}" class="mb-6 inline-block rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">{{ __('Continue') }}: {{ $next->title }}</a>
    @endif

    @forelse ($modules as $item)
        <x-panel :title="$item['module']->title" class="mb-4">
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($item['lessons'] as $lesson)
                    @php($p = $progress->get($lesson->id))
                    <li class="flex items-center justify-between gap-2 py-2">
                        <a href="{{ route('learn.lessons.show', $lesson) }}" class="text-indigo-700 hover:underline">{{ $lesson->title }}</a>
                        <span class="flex items-center gap-3 text-slate-500">
                            @if ($lesson->estimated_minutes) {{ __(':count min', ['count' => $lesson->estimated_minutes]) }} @endif
                            @if ($p?->isCompleted())
                                <x-badge color="green">{{ __('Completed') }}</x-badge>
                            @elseif ($p)
                                <x-badge color="amber">{{ __('In progress') }}</x-badge>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </x-panel>
    @empty
        <x-empty-state :title="__('No lessons yet')">{{ __('Lessons will appear here when your teacher publishes them.') }}</x-empty-state>
    @endforelse
</x-layouts.app>
