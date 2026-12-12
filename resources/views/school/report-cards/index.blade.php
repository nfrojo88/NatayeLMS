@php use App\Domains\Grading\Enums\ReportCardStatus; @endphp
<x-layouts.app :title="__('Report cards')">
    <form method="GET" class="mb-6 flex flex-wrap items-end gap-3">
        <x-select :label="__('Term')" name="term_id">
            @foreach ($terms as $t)
                <option value="{{ $t->id }}" @selected($term?->id === $t->id)>{{ $t->name }}</option>
            @endforeach
        </x-select>
        <x-select :label="__('Section')" name="section_id" :placeholder="__('Choose a section')">
            @foreach ($sections as $s)
                <option value="{{ $s->id }}" @selected($section?->id === $s->id)>{{ $s->label() }}</option>
            @endforeach
        </x-select>
        <x-button>{{ __('Show') }}</x-button>
    </form>

    @if ($term && $section)
        <div class="mb-4 flex flex-wrap gap-3">
            <form method="POST" action="{{ route('school.report-cards.generate') }}">
                @csrf <input type="hidden" name="term_id" value="{{ $term->id }}"> <input type="hidden" name="section_id" value="{{ $section->id }}">
                <x-button>{{ $cards->isEmpty() ? __('Generate report cards') : __('Regenerate') }}</x-button>
            </form>
            @if ($cards->contains('status', ReportCardStatus::Ready))
                <form method="POST" action="{{ route('school.report-cards.publish') }}">
                    @csrf <input type="hidden" name="term_id" value="{{ $term->id }}"> <input type="hidden" name="section_id" value="{{ $section->id }}">
                    <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">{{ __('Publish ready cards') }}</button>
                </form>
            @endif
        </div>
        <p class="mb-4 text-xs text-slate-500">{{ __('Report cards use published subject results only. They are built in the background; refresh to see progress.') }}</p>

        @if ($cards->isEmpty())
            <x-empty-state :title="__('No report cards yet for :section', ['section' => $section->label()])" />
        @else
            <x-table :headers="[__('Student'), __('Status'), __('Average'), __('Report card')]">
                @foreach ($cards as $card)
                    <tr>
                        <td class="px-4 py-2 font-medium">{{ $card->student->fullName() }}</td>
                        <td class="px-4 py-2"><x-badge :color="$card->status->color()">{{ $card->status->label() }}</x-badge>
                            @if ($card->status === ReportCardStatus::Failed)<span class="ml-2 text-xs text-red-700">{{ $card->summary_json['error'] ?? '' }}</span>@endif</td>
                        <td class="px-4 py-2 tabular-nums">{{ isset($card->summary_json['average']) ? $card->summary_json['average'].' % ('.($card->summary_json['average_grade'] ?? '—').')' : '—' }}</td>
                        <td class="px-4 py-2">
                            @if ($card->storage_key && in_array($card->status, [ReportCardStatus::Ready, ReportCardStatus::Published]))
                                <a href="{{ \App\Http\Controllers\School\Assessment\ReportCardController::url($card) }}" class="text-indigo-700 hover:underline">{{ __('Download PDF') }}</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    @endif
</x-layouts.app>
