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
                    <button class="btn btn-secondary">{{ __('Publish ready cards') }}</button>
                </form>
            @endif
            <a href="{{ route('school.report-comments.edit', [$section, 'term_id' => $term->id]) }}" class="btn btn-secondary">{{ __('Class teacher\'s comments') }}</a>
            <a href="{{ route('school.year-end.index', ['section_id' => $section->id]) }}" class="btn btn-secondary">{{ __('Year-end results') }}</a>
        </div>
        <p class="mb-4 text-xs text-slate-500">{{ __('Report cards use published subject results only. They are built in the background; refresh to see progress.') }}</p>

        @if ($cards->isEmpty())
            <x-empty-state :title="__('No report cards yet for :section', ['section' => $section->label()])" />
        @else
            <x-table :headers="[__('Student'), __('Status'), __('Average'), __('Rank'), __('Conduct'), __('Report card')]">
                @foreach ($cards as $card)
                    <tr>
                        <td class="px-4 py-2 font-medium">{{ $card->student->fullName() }}</td>
                        <td class="px-4 py-2"><x-badge :color="$card->status->color()">{{ $card->status->label() }}</x-badge>
                            @if ($card->status === ReportCardStatus::Failed)<span class="ml-2 text-xs text-red-700">{{ $card->summary_json['error'] ?? '' }}</span>@endif</td>
                        <td class="px-4 py-2 tabular-nums">{{ isset($card->summary_json['average']) ? $card->summary_json['average'].' % ('.($card->summary_json['average_grade'] ?? '—').')' : '—' }}</td>
                        <td class="px-4 py-2 tabular-nums">{{ isset($card->summary_json['rank']) ? __(':rank of :total', ['rank' => $card->summary_json['rank'], 'total' => $card->summary_json['ranked_of']]) : '—' }}</td>
                        <td class="px-4 py-2">
                            @if ($c = $comments->get($card->student_id))
                                {{ $c->conduct?->value ?? '—' }}@if ($c->comment) <span class="text-xs text-slate-500">· {{ __('comment') }}</span>@endif
                            @else
                                <span class="text-xs text-slate-500">{{ __('Not written') }}</span>
                            @endif
                        </td>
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
