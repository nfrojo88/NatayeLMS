<x-layouts.app title="My learning">
    @if ($courses->isEmpty())
        <x-empty-state title="No courses yet">Your teachers have not published any courses for your classes yet.</x-empty-state>
    @else
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($courses as $item)
                <x-panel>
                    <h2 class="font-semibold"><a href="{{ route('learn.courses.show', $item['course']) }}" class="hover:text-indigo-700">{{ $item['course']->title }}</a></h2>
                    <p class="mb-3 text-sm text-slate-500">{{ $item['course']->subject?->name }}</p>
                    @include('learn._progress', ['percent' => $item['percent']])
                    <p class="mt-2 text-sm text-slate-600">{{ $item['completed'] }} of {{ $item['total'] }} lessons completed</p>
                    @if ($item['next'])
                        <a href="{{ route('learn.lessons.show', $item['next']) }}" class="mt-3 inline-block text-sm font-medium text-indigo-700 hover:underline">
                            {{ $item['completed'] > 0 ? 'Continue' : 'Start' }}: {{ $item['next']->title }} →
                        </a>
                    @elseif ($item['total'] > 0)
                        <p class="mt-3 text-sm text-green-700">All lessons completed.</p>
                    @endif
                </x-panel>
            @endforeach
        </div>
    @endif
</x-layouts.app>
