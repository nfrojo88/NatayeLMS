<x-layouts.app :title="__('Messages')">
    <div class="mb-4 flex flex-wrap items-center gap-4 text-sm">
        @if ($canStart)
            <a href="{{ route('messages.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-700">{{ __('New message') }}</a>
        @endif
        @if ($openReports !== null)
            <a href="{{ route('messages.reports') }}" class="text-indigo-700 hover:underline">{{ __('Reported messages (:count)', ['count' => $openReports]) }}</a>
        @endif
    </div>

    @if ($conversations->isEmpty())
        <x-empty-state :title="__('No messages yet')">{{ __('Conversations between teachers and parents appear here.') }}</x-empty-state>
    @else
        <ul class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
            @foreach ($conversations as $conversation)
                @php($other = $conversation->otherParticipant(auth()->user()))
                @php($unread = $conversation->isUnreadFor(auth()->user()))
                <li class="px-4 py-3 {{ $unread ? 'bg-indigo-50/50' : '' }}">
                    <a href="{{ route('messages.show', $conversation) }}" class="block">
                        <span class="block text-sm {{ $unread ? 'font-semibold text-slate-900' : 'text-slate-700' }}">{{ $other?->user->name ?? __('Former member') }}</span>
                        <span class="block text-sm text-slate-600">{{ __('About :student', ['student' => $conversation->student->fullName()]) }}</span>
                        <span class="block text-xs text-slate-400">{{ $conversation->last_message_at->diffForHumans() }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $conversations->links() }}</div>
    @endif
</x-layouts.app>
