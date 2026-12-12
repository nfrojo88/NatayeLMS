{{-- Live lessons from Agenda::studentLive/teacherLive. $join: show the meeting link when it is time; $withClass: show the section. --}}
@foreach ($lessons as $lesson)
    <div class="border-t border-slate-100 py-2 text-sm first:border-0">
        <div class="flex flex-wrap items-center gap-2">
            <span class="w-32 shrink-0 font-mono text-xs">{{ $currentSchool->local($lesson->starts_at, 'D M j, H:i') }}</span>
            <span class="font-medium {{ $lesson->isCancelled() ? 'line-through text-slate-400' : '' }}">{{ $lesson->title }}</span>
            <span class="text-xs text-slate-500">{{ ($withClass ?? false) ? $lesson->offering->label() : $lesson->offering->subject->name }} · {{ trans_choice('{1} :count minute|[2,*] :count minutes', $lesson->minutes()) }}</span>
            @if ($lesson->isCancelled())
                <x-badge color="red">{{ __('Cancelled') }}</x-badge>
            @elseif ($lesson->isLive())
                <x-badge color="green">{{ __('Now') }}</x-badge>
            @endif
        </div>
        @unless ($lesson->isCancelled())
            <p class="mt-0.5 pl-0 text-xs text-slate-600 sm:pl-34">
                {{ $lesson->mode->label() }}@if ($lesson->location) · {{ $lesson->location }}@endif
                @if ($lesson->notes) · {{ $lesson->notes }}@endif
            </p>
            @if (($join ?? false) && $lesson->canJoin())
                <a href="{{ $lesson->meeting_url }}" target="_blank" rel="noopener noreferrer"
                   class="mt-1 inline-block rounded-md bg-green-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-green-700">{{ __('Join the lesson') }}</a>
            @elseif (($join ?? false) && $lesson->mode === \App\Domains\Learning\Enums\LiveLessonMode::Online)
                <p class="mt-0.5 text-xs text-slate-500">{{ __('The link appears here :minutes minutes before the start.', ['minutes' => \App\Domains\Learning\Models\LiveLesson::JOIN_EARLY_MINUTES]) }}</p>
            @endif
        @else
            @if ($lesson->cancel_reason)<p class="mt-0.5 text-xs text-slate-500">{{ $lesson->cancel_reason }}</p>@endif
        @endunless
    </div>
@endforeach
