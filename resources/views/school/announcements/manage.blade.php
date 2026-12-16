<x-layouts.app :title="__('Manage announcements')">
    <p class="mb-6 flex gap-4 text-sm">
        <a href="{{ route('school.announcements.index') }}" class="text-indigo-700 hover:underline">← {{ __('Announcements') }}</a>
        <a href="{{ route('school.announcements.create') }}" class="text-indigo-700 hover:underline">{{ __('New announcement') }}</a>
    </p>

    @if ($announcements->isEmpty())
        <x-empty-state :title="__('Nothing yet')">{{ __('Announcements you write appear here, including drafts.') }}</x-empty-state>
    @else
        <x-table :headers="[__('Title'), __('Audience'), __('Author'), __('Published'), __('Expires'), __('Read by'), __('Status')]">
            @foreach ($announcements as $announcement)
                <tr>
                    <td class="px-4 py-2">
                        <a href="{{ $announcement->status->value === 'draft' ? route('school.announcements.edit', $announcement) : route('school.announcements.show', $announcement) }}"
                           class="text-indigo-700 hover:underline">{{ $announcement->title }}</a>
                    </td>
                    <td class="px-4 py-2 text-slate-600">{{ $announcement->audience_type->label() }}</td>
                    <td class="px-4 py-2 text-slate-600">{{ $announcement->createdBy?->name ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $currentSchool->local($announcement->published_at, 'M j, Y') ?: '—' }}</td>
                    <td class="px-4 py-2">{{ $currentSchool->local($announcement->expires_at, 'M j, Y') ?: '—' }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ $announcement->status->value === 'draft' ? '—' : $announcement->reads_count }}</td>
                    <td class="px-4 py-2"><x-badge :color="$announcement->status->color()">{{ $announcement->status->label() }}</x-badge></td>
                </tr>
            @endforeach
        </x-table>
        <div class="mt-4">{{ $announcements->links() }}</div>
    @endif
</x-layouts.app>
