<x-layouts.app :title="__('Permission slips · :name', ['name' => $student->fullName()])" :subtitle="__('Trips and events the school needs your permission for. You can change your answer until the reply date.')">
    <p class="mb-4 text-sm"><a href="{{ route('family.show', $student) }}" class="text-indigo-700 hover:underline">← {{ $student->fullName() }}</a></p>
    @error('consent') <p class="mb-4 rounded-xl bg-red-50 px-4 py-2 text-sm text-red-700">{{ $message }}</p> @enderror

    <div class="space-y-4">
        @forelse ($requests as $consent)
            @php($r = $consent->responses->first())
            <article class="card p-5 text-sm">
                <header class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">{{ $consent->title }}</h2>
                        <p class="text-xs text-slate-500">{{ $consent->event_date->translatedFormat('l, M j, Y') }} · {{ __('Reply by :date', ['date' => $consent->respond_by->translatedFormat('D, M j')]) }}</p>
                    </div>
                    @if ($r === null)
                        <x-badge color="amber">{{ __('Waiting for your answer') }}</x-badge>
                    @elseif ($r->agreed)
                        <x-badge color="green">{{ __('You said yes') }}</x-badge>
                    @else
                        <x-badge color="red">{{ __('You said no') }}</x-badge>
                    @endif
                </header>
                <p class="mt-3 whitespace-pre-line text-slate-700">{{ $consent->details }}</p>
                @if ($r)
                    <p class="mt-2 text-xs text-slate-500">{{ __('Answered by :name on :date', ['name' => $r->respondedBy?->name ?? __('the school'), 'date' => $r->updated_at->translatedFormat('M j')]) }}@if ($r->note) · “{{ $r->note }}”@endif</p>
                @endif

                @if ($consent->isOpen($today))
                    <form method="POST" action="{{ route('family.consent.respond', [$student, $consent]) }}" class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                        @csrf
                        <x-field :label="__('Note for the school (optional)')" name="note" :value="$r?->note" maxlength="300" />
                        <div class="flex flex-wrap gap-2">
                            <button name="agreed" value="1" class="btn btn-primary btn-sm">{{ __('Yes, :name may take part', ['name' => $student->first_name]) }}</button>
                            <button name="agreed" value="0" class="btn btn-secondary btn-sm">{{ __('No') }}</button>
                        </div>
                    </form>
                @else
                    <p class="mt-3 text-xs text-slate-500">{{ __('Answers are closed.') }}</p>
                @endif
            </article>
        @empty
            <x-empty-state icon="document" :title="__('No permission slips')">{{ __('When the school asks permission for a trip or event, it appears here.') }}</x-empty-state>
        @endforelse
    </div>
</x-layouts.app>
