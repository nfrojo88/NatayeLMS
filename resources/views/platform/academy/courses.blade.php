<x-layouts.app :title="__('Academy courses')" :subtitle="__('Courses and videos Nataye publishes for every school. Schools and families open them with a subscription.')">
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-3 lg:col-span-2">
            @forelse ($courses as $course)
                <a href="{{ route('platform.academy.courses.show', $course) }}" class="card block p-4 text-sm hover:border-indigo-300">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-slate-900">{{ $course->title }}</span>
                        <span class="flex gap-2">
                            @if ($course->is_free) <x-badge color="green">{{ __('Free to watch') }}</x-badge> @endif
                            <x-badge :color="$course->is_published ? 'green' : 'amber'">{{ $course->is_published ? __('Published') : __('Draft') }}</x-badge>
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ $course->exam_level->label() }} · {{ $course->subject }} · {{ trans_choice('{0} no lessons yet|{1} :count lesson|[2,*] :count lessons', $course->lessons_count) }}</p>
                </a>
            @empty
                <x-empty-state icon="video" :title="__('No academy courses yet')">{{ __('Create the first course, add video lessons, then publish it.') }}</x-empty-state>
            @endforelse
        </div>

        <x-panel :title="__('New course')">
            <form method="POST" action="{{ route('platform.academy.courses.store') }}" class="space-y-4">
                @csrf
                @include('platform.academy.course-fields', ['course' => null])
                <x-button>{{ __('Create course') }}</x-button>
            </form>
        </x-panel>
    </div>
</x-layouts.app>
