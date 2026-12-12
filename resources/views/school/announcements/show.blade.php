<x-layouts.app :title="$announcement->title">
    <p class="mb-4 text-sm"><a href="{{ route('school.announcements.index') }}" class="text-indigo-700 hover:underline">← {{ __('Announcements') }}</a></p>
    <x-panel class="max-w-3xl">
        <p class="mb-4 text-xs text-slate-500">
            {{ $currentSchool->local($announcement->published_at, 'l, F j, Y H:i') ?: __('Not published') }}
            · {{ $announcement->createdBy?->name ?? '—' }}
            · {{ $announcement->audience_type->label() }}@if ($offerings->isNotEmpty()): {{ $offerings->join(', ') }}@endif
            @if ($announcement->expires_at) · {{ __('until :date', ['date' => $currentSchool->local($announcement->expires_at, 'M j, Y H:i')]) }} @endif
        </p>
        <div class="whitespace-pre-line text-slate-800">{{ $announcement->body }}</div>
    </x-panel>

    @if ($canManage)
        <div class="mt-6 flex items-center gap-4 text-sm">
            <x-badge :color="$announcement->status->color()">{{ $announcement->status->label() }}</x-badge>
            @if ($announcement->status->value === 'draft')
                <a href="{{ route('school.announcements.edit', $announcement) }}" class="text-indigo-700 hover:underline">Edit draft</a>
            @endif
            @if ($announcement->status->value !== 'archived')
                <form method="POST" action="{{ route('school.announcements.archive', $announcement) }}" onsubmit="return confirm('Archive this announcement? It will no longer be shown.')">
                    @csrf
                    <button class="text-red-700 hover:underline">Archive</button>
                </form>
            @endif
        </div>
    @endif
</x-layouts.app>
