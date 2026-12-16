<x-layouts.app :title="__('Announcements')">
    @if ($canWrite)
        <p class="mb-6 flex gap-4 text-sm">
            <a href="{{ route('school.announcements.create') }}" class="text-indigo-700 hover:underline">{{ __('New announcement') }}</a>
            <a href="{{ route('school.announcements.manage') }}" class="text-indigo-700 hover:underline">{{ __('Manage announcements') }}</a>
        </p>
    @endif

    @if ($announcements->isEmpty())
        <x-empty-state :title="__('No announcements')">{{ __('School and class announcements will appear here.') }}</x-empty-state>
    @else
        <div class="space-y-4">
            @foreach ($announcements as $announcement)
                <x-panel>
                    <h2 class="flex flex-wrap items-center gap-2 font-semibold">
                        <a href="{{ route('school.announcements.show', $announcement) }}" class="hover:text-indigo-700">{{ $announcement->title }}</a>
                        @if (! $readIds->has($announcement->id) && $announcement->created_by_user_id !== auth()->id())
                            <x-badge color="indigo">{{ __('New') }}</x-badge>
                        @endif
                    </h2>
                    <p class="mb-2 text-xs text-slate-500">{{ $currentSchool->local($announcement->published_at, 'M j, Y H:i') }} · {{ $announcement->audience_type->label() }}</p>
                    <p class="whitespace-pre-line text-sm text-slate-700">{{ Str::limit($announcement->body, 400) }}</p>
                </x-panel>
            @endforeach
        </div>
        <div class="mt-4">{{ $announcements->links() }}</div>
    @endif
</x-layouts.app>
