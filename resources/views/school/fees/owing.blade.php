@php use App\Domains\Fees\Fees; @endphp
<x-layouts.app :title="__('Who owes fees')" :subtitle="trans_choice('{0} No students owe anything.|{1} :count student owes :total.|[2,*] :count students owe :total.', $students->count(), ['total' => Fees::money((int) $students->sum(fn ($s) => $balances[$s->id]['balance']))])">
    <p class="mb-4 text-sm"><a href="{{ route('school.fees.index') }}" class="text-indigo-700 hover:underline">← {{ __('School fees') }}</a></p>
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        @include('school.fees._owing-filter')
        <div class="flex flex-wrap gap-2">
            <x-button variant="secondary" size="sm" :href="route('school.fees.owing', array_filter(['grade' => $gradeId, 'overdue' => $overdueOnly ? 1 : null, 'print' => 1]))">{{ __('Print list') }}</x-button>
            @php($overdueIds = $students->filter(fn ($s) => $balances[$s->id]['overdue'] > 0)->pluck('id'))
            @if ($overdueIds->isNotEmpty())
                <form method="POST" action="{{ route('school.fees.remind') }}" data-confirm="{{ trans_choice('{1} Remind the family of :count student with overdue fees?|[2,*] Remind the families of :count students with overdue fees?', $overdueIds->count()) }}">
                    @csrf
                    @foreach ($overdueIds as $id)
                        <input type="hidden" name="student_ids[]" value="{{ $id }}">
                    @endforeach
                    <x-button size="sm">{{ __('Remind families of overdue fees') }}</x-button>
                </form>
            @endif
        </div>
    </div>

    <x-table :headers="[__('Student'), __('Class'), __('Owes'), __('Overdue'), __('Parent\'s phone')]">
        @forelse ($students as $student)
            @php($b = $balances[$student->id])
            <tr>
                <td class="px-4 py-2"><a href="{{ route('school.fees.students.show', $student) }}" class="font-medium text-indigo-700 hover:underline">{{ $student->fullName() }}</a><span class="block text-xs text-slate-500">{{ $student->admission_number }}@if ($student->status !== \App\Domains\People\Enums\StudentStatus::Active) · {{ __('Left the school') }}@endif</span></td>
                <td class="px-4 py-2 text-slate-600">{{ $student->activeEnrollment?->section?->label() ?? '—' }}</td>
                <td class="px-4 py-2 font-semibold tabular-nums">{{ Fees::money($b['balance']) }}</td>
                <td class="px-4 py-2 tabular-nums">@if ($b['overdue'] > 0)<x-badge color="red">{{ Fees::money($b['overdue']) }}</x-badge>@else — @endif</td>
                <td class="px-4 py-2 text-xs tabular-nums text-slate-600">
                    @foreach ($student->guardianLinks->sortByDesc('is_primary')->take(2) as $link)
                        <span class="block">{{ $link->guardian->full_name }} · {{ $link->guardian->phone }}</span>
                    @endforeach
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">{{ __('Nobody owes anything here.') }}</td></tr>
        @endforelse
    </x-table>
</x-layouts.app>
