<x-layouts.app :title="__('Video moderation')">
    <p class="mb-6 text-sm">
        <a href="{{ route('school.videos.index') }}" class="text-indigo-700 hover:underline">← {{ __('Videos') }}</a>
    </p>

    <h2 class="mb-3 font-semibold">{{ __('Open reports') }}</h2>
    @if ($reports->isEmpty())
        <x-empty-state :title="__('No open reports')">{{ __('Reports from students and staff will appear here.') }}</x-empty-state>
    @else
        <div class="space-y-4">
            @foreach ($reports as $videoReports)
                @php($video = $videoReports->first()->video)
                <x-panel>
                    <h3 class="font-semibold"><a href="{{ route('school.videos.show', $video) }}" class="hover:text-indigo-700">{{ $video->title }}</a></h3>
                    <ul class="my-3 divide-y divide-slate-100 text-sm">
                        @foreach ($videoReports as $report)
                            <li class="flex flex-wrap items-start justify-between gap-3 py-2">
                                <div>
                                    <span class="font-medium">{{ $report->reason->label() }}</span>
                                    <span class="text-xs text-slate-500">· {{ $report->reporter?->name }} · {{ $report->created_at->diffForHumans() }}</span>
                                    @if ($report->details) <p class="text-slate-600">{{ $report->details }}</p> @endif
                                </div>
                                <form method="POST" action="{{ route('school.videos.reports.dismiss', $report) }}" class="flex gap-2">
                                    @csrf
                                    <input name="resolution_note" placeholder="{{ __('Note (optional)') }}" maxlength="255" class="rounded-md border border-slate-300 px-2 py-1 text-xs">
                                    <button class="text-xs text-slate-700 hover:underline">{{ __('Dismiss') }}</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                    <form method="POST" action="{{ route('school.videos.block', $video) }}" class="flex flex-wrap items-end gap-2">
                        @csrf
                        <input name="blocked_reason" required maxlength="500" placeholder="{{ __('Reason for blocking') }}" class="min-w-0 flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <x-button variant="danger">{{ __('Block video') }}</x-button>
                    </form>
                </x-panel>
            @endforeach
        </div>
    @endif

    <h2 class="mb-3 mt-8 font-semibold">{{ __('Blocked videos') }}</h2>
    @if ($blocked->isEmpty())
        <p class="text-sm text-slate-500">{{ __('None.') }}</p>
    @else
        <x-table :headers="[__('Video'), __('Added by'), __('Reason'), '']">
            @foreach ($blocked as $video)
                <tr>
                    <td class="px-4 py-2"><a href="{{ route('school.videos.show', $video) }}" class="text-indigo-700 hover:underline">{{ $video->title }}</a></td>
                    <td class="px-4 py-2">{{ $video->creator?->name }}</td>
                    <td class="px-4 py-2 text-slate-600">{{ $video->blocked_reason }}</td>
                    <td class="px-4 py-2 text-right">
                        <form method="POST" action="{{ route('school.videos.restore', $video) }}">
                            @csrf
                            <button class="text-sm text-indigo-700 hover:underline">{{ __('Restore') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif
</x-layouts.app>
