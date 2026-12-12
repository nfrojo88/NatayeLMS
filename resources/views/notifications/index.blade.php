<x-layouts.app :title="__('Notifications')">
    <p class="mb-4 text-sm"><a href="{{ route('notifications.preferences') }}" class="text-indigo-700 hover:underline">{{ __('Email settings') }}</a></p>
    @if ($notifications->isEmpty())
        <x-empty-state :title="__('No notifications')">{{ __('You will be notified about announcements, lessons, assignments and results here.') }}</x-empty-state>
    @else
        <form method="POST" action="{{ route('notifications.read-all') }}" class="mb-4">
            @csrf
            <button class="text-sm text-indigo-700 hover:underline">{{ __('Mark all as read') }}</button>
        </form>
        <ul class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
            @foreach ($notifications as $notification)
                <li class="px-4 py-3 {{ $notification->read_at ? '' : 'bg-indigo-50/50' }}">
                    <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
                        @csrf
                        <button class="w-full text-left">
                            <span class="block text-sm {{ $notification->read_at ? 'text-slate-700' : 'font-semibold text-slate-900' }}">{{ $notification->data['title'] ?? __('Notification') }}</span>
                            <span class="block text-sm text-slate-600">{{ $notification->data['body'] ?? '' }}</span>
                            <span class="block text-xs text-slate-400">{{ $notification->created_at->diffForHumans() }}</span>
                        </button>
                    </form>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $notifications->links() }}</div>
    @endif
</x-layouts.app>
