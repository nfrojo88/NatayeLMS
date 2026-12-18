<x-layouts.app :title="__('Leave requests')" :subtitle="__('Approve or decline. An approved request from a teacher is added to cover lessons so you can plan who takes their classes.')">
    <p class="mb-4 text-sm"><a href="{{ route('school.leave.index') }}" class="text-indigo-700 hover:underline">← {{ __('Leave') }}</a></p>
    @error('leave') <p class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</p> @enderror

    <div class="space-y-4">
        @forelse ($pending as $leave)
            <article class="card p-4 text-sm">
                <header class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-semibold text-slate-900">{{ $leave->membership->user->name }}</span>
                    <span class="text-xs text-slate-500">{{ __('Asked :date', ['date' => $currentSchool->local($leave->created_at, 'M j')]) }}</span>
                </header>
                <p class="mt-1">
                    {{ $leave->starts_on->translatedFormat('D, M j') }}@if ($leave->days() > 1) – {{ $leave->ends_on->translatedFormat('D, M j') }}@endif
                    · {{ trans_choice('{1} :count day|[2,*] :count days', $leave->days()) }} · {{ $leave->reason->label() }}
                    @if ($missed[$leave->id] > 0)
                        <x-badge color="amber">{{ trans_choice('{1} :count lesson to cover|[2,*] :count lessons to cover', $missed[$leave->id]) }}</x-badge>
                    @endif
                </p>
                @if ($leave->note)
                    <p class="mt-1 text-slate-600">“{{ $leave->note }}”</p>
                @endif
                <div class="mt-3 grid gap-3 md:grid-cols-2">
                    <form method="POST" action="{{ route('school.leave.approve', $leave) }}" class="flex items-end gap-2">
                        @csrf
                        <div class="flex-1"><x-field :label="__('Note (optional)')" name="decision_note" maxlength="300" /></div>
                        <x-button>{{ __('Approve') }}</x-button>
                    </form>
                    <form method="POST" action="{{ route('school.leave.decline', $leave) }}" class="flex items-end gap-2">
                        @csrf
                        <div class="flex-1"><x-field :label="__('Why not?')" name="decision_note" maxlength="300" /></div>
                        <x-button variant="danger">{{ __('Decline') }}</x-button>
                    </form>
                </div>
            </article>
        @empty
            <x-empty-state icon="calendar" :title="__('No requests waiting')">{{ __('New requests from staff appear here.') }}</x-empty-state>
        @endforelse
    </div>

    @if ($recent->isNotEmpty())
        <h2 class="mb-3 mt-8 text-lg font-semibold">{{ __('Recently answered') }}</h2>
        <div class="card divide-y divide-slate-100 text-sm">
            @foreach ($recent as $leave)
                <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2">
                    <span>
                        <span class="font-medium">{{ $leave->membership->user->name }}</span>
                        · {{ $leave->starts_on->translatedFormat('M j') }}@if ($leave->days() > 1) – {{ $leave->ends_on->translatedFormat('M j') }}@endif
                        <span class="block text-xs text-slate-500">{{ $leave->decidedBy?->user?->name }}@if ($leave->decision_note) · “{{ $leave->decision_note }}”@endif</span>
                    </span>
                    <x-badge :color="$leave->status->color()">{{ $leave->status->label() }}</x-badge>
                </div>
            @endforeach
        </div>
    @endif
</x-layouts.app>
