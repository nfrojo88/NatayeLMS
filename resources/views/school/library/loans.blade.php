<x-layouts.app :title="$overdue ? __('Overdue books') : __('Books on loan')" :subtitle="__('Mark books returned when they come back. Reminders go to the student and their family, at most once a day.')">
    <div class="mb-4 flex flex-wrap items-center gap-4 text-sm">
        <a href="{{ route('school.library.index') }}" class="text-indigo-700 hover:underline">← {{ __('Library') }}</a>
        <a href="{{ route('school.library.loans') }}" @class(['font-semibold text-slate-900' => ! $overdue, 'text-indigo-700 hover:underline' => $overdue])>{{ __('All on loan') }}</a>
        <a href="{{ route('school.library.loans', ['overdue' => 1]) }}" @class(['font-semibold text-slate-900' => $overdue, 'text-indigo-700 hover:underline' => ! $overdue])>{{ __('Overdue (:count)', ['count' => $overdueCount]) }}</a>
        @if ($overdueCount > 0)
            <form method="POST" action="{{ route('school.library.loans.remind-all') }}" class="ml-auto">
                @csrf
                <x-button>{{ __('Remind everyone overdue') }}</x-button>
            </form>
        @endif
    </div>

    @if ($loans->isEmpty())
        <x-empty-state icon="book" :title="$overdue ? __('Nothing overdue') : __('No books on loan')">{{ $overdue ? __('Every book on loan is within its return date.') : __('Lend a book from its page in the library.') }}</x-empty-state>
    @else
        <div class="card overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-2">{{ __('Book') }}</th>
                        <th class="px-4 py-2">{{ __('Student') }}</th>
                        <th class="px-4 py-2">{{ __('Due') }}</th>
                        <th class="px-4 py-2"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($loans as $loan)
                        <tr>
                            <td class="px-4 py-2"><a href="{{ route('school.library.books.show', $loan->book) }}" class="text-indigo-700 hover:underline">{{ $loan->book->title }}</a></td>
                            <td class="px-4 py-2">
                                {{ $loan->student->fullName() }}
                                <span class="block text-xs text-slate-500">{{ collect([$loan->student->admission_number, $loan->student->activeEnrollment?->section?->label()])->filter()->join(' · ') }}</span>
                            </td>
                            <td class="px-4 py-2 whitespace-nowrap">
                                {{ $loan->due_on->translatedFormat('M j') }}
                                @if ($loan->isOverdue($today))
                                    <x-badge color="red">{{ trans_choice('{1} :count day late|[2,*] :count days late', $loan->daysOverdue($today)) }}</x-badge>
                                @endif
                                @if ($loan->reminded_at)
                                    <span class="block text-xs text-slate-500">{{ __('Reminded :date', ['date' => $currentSchool->local($loan->reminded_at, 'M j')]) }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-2">
                                <div class="flex justify-end gap-3">
                                    @if ($loan->isOverdue($today))
                                        <form method="POST" action="{{ route('school.library.loans.remind', $loan) }}">
                                            @csrf
                                            <button class="text-xs text-indigo-700 hover:underline">{{ __('Remind') }}</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('school.library.loans.return', $loan) }}">
                                        @csrf
                                        <button class="text-xs font-medium text-indigo-700 hover:underline">{{ __('Mark returned') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $loans->links() }}</div>
    @endif
</x-layouts.app>
