<x-layouts.app :title="$club->name" :subtitle="collect([$club->meets, $club->leader?->user?->name ? __('Led by :name', ['name' => $club->leader->user->name]) : null])->filter()->join(' · ')">
    <div class="mb-4 flex flex-wrap gap-4 text-sm">
        <a href="{{ route('school.clubs.index') }}" class="text-indigo-700 hover:underline">← {{ __('Clubs') }}</a>
        <a href="{{ route('school.clubs.print', $club) }}" class="text-indigo-700 hover:underline">{{ __('Print member list') }}</a>
    </div>
    @if ($club->description)
        <p class="mb-6 max-w-3xl whitespace-pre-line text-sm text-slate-700">{{ $club->description }}</p>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-panel :title="$club->capacity ? __('Members (:count of :capacity)', ['count' => $club->members_count, 'capacity' => $club->capacity]) : __('Members (:count)', ['count' => $club->members_count])">
                <form method="POST" action="{{ route('school.clubs.members.store', $club) }}" class="mb-4 flex flex-wrap items-start gap-3">
                    @csrf
                    <x-field :label="__('Admission number')" name="admission_number" required maxlength="50" :hint="__('On the student\'s ID card.')" />
                    <div class="pt-7"><x-button>{{ __('Add member') }}</x-button></div>
                </form>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($members as $member)
                        <li class="flex items-center justify-between gap-2 py-2">
                            <span>
                                <span class="font-medium">{{ $member->student->fullName() }}</span>
                                <span class="block text-xs text-slate-500">{{ collect([$member->student->admission_number, $member->student->activeEnrollment?->section?->label()])->filter()->join(' · ') }}</span>
                            </span>
                            <form method="POST" action="{{ route('school.clubs.members.destroy', [$club, $member]) }}" data-confirm="{{ __('Remove :name from the club?', ['name' => $member->student->fullName()]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="text-xs text-red-700 hover:underline">{{ __('Remove') }}</button>
                            </form>
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">{{ __('No members yet.') }}</li>
                    @endforelse
                </ul>
            </x-panel>

            <x-panel :title="__('Notices')">
                <form method="POST" action="{{ route('school.clubs.notices.store', $club) }}" class="mb-4 space-y-3">
                    @csrf
                    <x-textarea :label="__('New notice')" name="body" rows="3" required maxlength="1000" :hint="__('For example: no meeting this week; bring sports shoes on Friday.')" />
                    <x-button>{{ __('Send to members and families') }}</x-button>
                </form>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($notices as $notice)
                        <li class="py-2">
                            <p class="whitespace-pre-line text-slate-700">{{ $notice->body }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $currentSchool->local($notice->created_at, 'M j, H:i') }}@if ($notice->postedBy?->user) · {{ $notice->postedBy->user->name }}@endif</p>
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">{{ __('No notices yet.') }}</li>
                    @endforelse
                </ul>
            </x-panel>
        </div>

        @if ($manages)
            <div class="space-y-4">
                <x-panel :title="__('Edit club')">
                    <form method="POST" action="{{ route('school.clubs.update', $club) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        @include('school.clubs.fields', ['club' => $club])
                        <x-button>{{ __('Save') }}</x-button>
                    </form>
                </x-panel>
                <form method="POST" action="{{ route('school.clubs.close', $club) }}" data-confirm="{{ __('Close :name? Members will no longer see it.', ['name' => $club->name]) }}">
                    @csrf
                    <button class="text-sm text-red-700 hover:underline">{{ __('Close the club') }}</button>
                </form>
            </div>
        @endif
    </div>
</x-layouts.app>
