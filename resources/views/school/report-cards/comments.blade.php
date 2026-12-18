@php use App\Domains\Grading\Enums\ReportCardStatus; use App\Domains\Grading\Models\ReportCardComment; @endphp
<x-layouts.app :title="__('Report card comments')" :subtitle="__('The class teacher\'s conduct grade and comment for each student. They are printed on the term report card.')">
    <div class="mb-6 flex flex-wrap items-end gap-x-6 gap-y-3">
        <div>
            <p class="text-sm text-slate-500">{{ __('Section') }}</p>
            <p class="text-lg font-semibold">{{ $section->label() }}</p>
        </div>
        <div>
            <p class="text-sm text-slate-500">{{ __('Homeroom teacher') }}</p>
            <p class="font-medium">{{ $section->homeroomTeacher?->user?->name ?? __('None yet') }}</p>
        </div>
        @if ($terms->isNotEmpty())
            <form method="GET">
                <x-select :label="__('Term')" name="term_id" data-auto-submit>
                    @foreach ($terms as $t)
                        <option value="{{ $t->id }}" @selected($term?->id === $t->id)>{{ $t->name }}</option>
                    @endforeach
                </x-select>
            </form>
        @endif
        @if ($canManageCards && $term)
            <a href="{{ route('school.report-cards.index', ['term_id' => $term->id, 'section_id' => $section->id]) }}" class="text-sm text-indigo-700 hover:underline">{{ __('Report cards') }}</a>
        @endif
    </div>

    @if ($term === null)
        <x-empty-state icon="calendar" :title="__('This academic year has no terms yet')" />
    @elseif ($students->isEmpty())
        <x-empty-state icon="users" :title="__('No students in this section yet')" />
    @else
        <form method="POST" action="{{ route('school.report-comments.update', $section) }}">
            @csrf @method('PUT')
            <input type="hidden" name="term_id" value="{{ $term->id }}">
            <div class="card overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-slate-600">
                        <tr>
                            <th class="px-4 py-2">{{ __('Student') }}</th>
                            <th class="px-4 py-2">{{ __('Conduct') }}</th>
                            <th class="px-4 py-2">{{ __('Comment') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($students as $student)
                            @php
                                $comment = $comments->get($student->id);
                                $card = $cards->get($student->id);
                                $locked = $card?->status === ReportCardStatus::Published;
                                $stale = $comment && $card?->status === ReportCardStatus::Ready && $card->generated_at && $comment->updated_at->gt($card->generated_at);
                                $field = "rows.{$student->id}";
                            @endphp
                            <tr class="align-top">
                                <td class="px-4 py-3">
                                    <p class="whitespace-nowrap font-medium">{{ $student->fullName() }}</p>
                                    <p class="text-xs text-slate-500">{{ $student->admission_number }}</p>
                                    @php($b = $behaviour->get($student->id))
                                    <a href="{{ route('school.students.behaviour', $student) }}" class="mt-1 block whitespace-nowrap text-xs text-indigo-700 hover:underline">{{ $b ? __(':praise praise · :concern concerns', ['praise' => $b['praise'], 'concern' => $b['concern']]) : __('No behaviour notes') }}</a>
                                    @if ($locked)
                                        <x-badge color="green" class="mt-1">{{ __('Report card published') }}</x-badge>
                                    @elseif ($stale)
                                        <x-badge color="amber" class="mt-1">{{ __('Changed after the card was made') }}</x-badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($locked)
                                        {{ $comment?->conduct?->title() ?? '—' }}
                                    @else
                                        <select name="rows[{{ $student->id }}][conduct]" class="input w-48 py-1.5 pr-8 text-sm" aria-label="{{ __('Conduct for :name', ['name' => $student->fullName()]) }}">
                                            <option value="">—</option>
                                            @foreach ($grades as $grade)
                                                <option value="{{ $grade->value }}" @selected(old("$field.conduct", $comment?->conduct?->value) === $grade->value)>{{ $grade->title() }}</option>
                                            @endforeach
                                        </select>
                                        @error("$field.conduct")<span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span>@enderror
                                    @endif
                                </td>
                                <td class="w-full px-4 py-3">
                                    @if ($locked)
                                        <p class="whitespace-pre-line">{{ $comment?->comment ?? '—' }}</p>
                                    @else
                                        <textarea name="rows[{{ $student->id }}][comment]" rows="2" maxlength="{{ ReportCardComment::MAX_LENGTH }}" class="input text-sm"
                                            aria-label="{{ __('Comment for :name', ['name' => $student->fullName()]) }}">{{ old("$field.comment", $comment?->comment) }}</textarea>
                                        @error("$field.comment")<span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span>@enderror
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-4">
                <x-button>{{ __('Save comments') }}</x-button>
                <p class="text-xs text-slate-500">{{ __('Up to :count characters each. Comments are locked once the report card is published; report cards made before a change must be generated again to show it.', ['count' => ReportCardComment::MAX_LENGTH]) }}</p>
            </div>
        </form>
    @endif
</x-layouts.app>
