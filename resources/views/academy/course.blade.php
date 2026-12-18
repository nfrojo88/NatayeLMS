<x-layouts.app :title="$course->title" :subtitle="$course->exam_level->label().' · '.$course->subject">
    <p class="mb-4 text-sm"><a href="{{ route('academy.index') }}" class="text-indigo-700 hover:underline">← {{ __('Nataye Academy') }}</a></p>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            @if ($course->description)
                <p class="mb-4 whitespace-pre-line text-slate-700">{{ $course->description }}</p>
            @endif
            <ol class="card divide-y divide-slate-100">
                @foreach ($lessons as $lesson)
                    @php($open = $hasAccess || $course->is_free || $lesson->is_free)
                    <li class="flex items-center justify-between gap-3 p-4 text-sm">
                        <span class="flex items-center gap-3">
                            <span @class(['flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold', 'bg-green-100 text-green-800' => $completed->contains($lesson->id), 'bg-slate-100 text-slate-600' => ! $completed->contains($lesson->id)])>
                                {{ $completed->contains($lesson->id) ? '✓' : $loop->iteration }}
                            </span>
                            @if ($open)
                                <a href="{{ route('academy.lessons.show', $lesson) }}" class="font-medium text-slate-900 hover:text-indigo-700">{{ $lesson->title }}</a>
                            @else
                                <span class="text-slate-500">{{ $lesson->title }}</span>
                            @endif
                            @if ($lesson->hasVideo()) <x-icon name="video" class="h-4 w-4 text-slate-400" /> @endif
                        </span>
                        @if (! $course->is_free && $lesson->is_free && ! $hasAccess)
                            <x-badge color="green">{{ __('Free sample') }}</x-badge>
                        @elseif (! $open)
                            <span class="text-xs text-slate-500">🔒 {{ __('Subscribers') }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>

        <x-panel :title="__('Your progress')">
            @include('learn._progress', ['percent' => $progress['percent']])
            <p class="mt-2 text-sm text-slate-600">{{ __(':done of :total lessons completed', ['done' => $progress['done'], 'total' => $progress['total']]) }}</p>
            @if ($certificate)
                <a href="{{ route('academy.certificates.show', $certificate) }}" class="btn btn-primary btn-sm mt-3">🏅 {{ __('My certificate') }}</a>
            @elseif ($progress['total'] > 0)
                <p class="mt-2 text-xs text-slate-500">{{ __('Finish every lesson to earn a certificate.') }}</p>
            @endif
            @if (! $hasAccess && ! $course->is_free)
                <a href="{{ route('academy.subscribe') }}" class="btn btn-primary mt-4 w-full justify-center">{{ __('Subscribe to open every lesson') }}</a>
            @endif
        </x-panel>
    </div>
</x-layouts.app>
