<x-layouts.app :title="__('About :student', ['student' => $conversation->student->fullName()])">
    <p class="mb-4 text-sm">
        @if ($isReviewer)
            <a href="{{ route('messages.reports') }}" class="text-indigo-700 hover:underline">← {{ __('Reported messages') }}</a>
        @else
            <a href="{{ route('messages.index') }}" class="text-indigo-700 hover:underline">← {{ __('Messages') }}</a>
        @endif
    </p>

    <p class="mb-4 text-sm text-slate-600">
        @if ($isReviewer)
            {{ __('Between :names. You can see this conversation because a message in it was reported.', ['names' => $conversation->participants->map(fn ($p) => $p->user->name)->join(', ')]) }}
        @else
            {{ __('With :name', ['name' => $other?->user->name ?? __('Former member')]) }}
        @endif
    </p>

    <ol class="mb-6 space-y-3">
        @foreach ($messages as $message)
            @php($mine = $message->sender_user_id === auth()->id())
            <li class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                <div class="max-w-xl rounded-xl border px-4 py-3 text-sm {{ $mine ? 'border-indigo-200 bg-indigo-50' : 'border-slate-200 bg-surface' }}">
                    <p class="mb-1 text-xs text-slate-500">{{ $message->sender?->name ?? __('Former member') }} · {{ $currentSchool->local($message->created_at, 'M j, H:i') }}</p>
                    @if ($message->isHidden() && ! $isReviewer)
                        <p class="italic text-slate-500">{{ __('This message was hidden by the school.') }}</p>
                    @else
                        <p class="whitespace-pre-line break-words">{{ $message->body }}</p>
                        @if ($message->isHidden())
                            <p class="mt-2 text-xs text-amber-700">{{ __('Hidden: :reason', ['reason' => $message->hidden_reason]) }}</p>
                        @endif
                    @endif

                    @if ($me && ! $mine && ! $message->isHidden())
                        @if ($reportedIds->contains($message->id))
                            <p class="mt-2 text-xs text-slate-500">{{ __('You reported this message.') }}</p>
                        @else
                            <details class="mt-2 text-xs">
                                <summary class="cursor-pointer text-slate-500 hover:text-red-700">{{ __('Report') }}</summary>
                                <form method="POST" action="{{ route('messages.report', [$conversation, $message]) }}" class="mt-2 flex flex-wrap gap-2">
                                    @csrf
                                    <input name="reason" required maxlength="500" placeholder="{{ __('What is wrong with this message?') }}" class="input min-w-0 flex-1 px-2 py-1">
                                    <button class="btn btn-secondary text-red-700! shadow-[inset_0_0_0_1px_var(--color-red-300)]! hover:bg-red-50! btn-sm">{{ __('Report') }}</button>
                                </form>
                            </details>
                        @endif
                    @endif
                </div>
            </li>
        @endforeach
    </ol>

    @if ($canReply)
        <form method="POST" action="{{ route('messages.reply', $conversation) }}" class="max-w-2xl space-y-3">
            @csrf
            <x-textarea :label="__('Reply')" name="body" rows="4" maxlength="{{ \App\Domains\Communication\Models\Message::MAX_LENGTH }}" required />
            <x-button>{{ __('Send') }}</x-button>
        </form>
    @elseif ($me)
        <p class="text-sm text-slate-500">{{ __('You can no longer send messages in this conversation.') }}</p>
    @endif
</x-layouts.app>
