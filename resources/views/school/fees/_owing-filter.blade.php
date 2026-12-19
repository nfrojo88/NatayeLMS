<form method="GET" action="{{ route('school.fees.owing') }}" class="flex flex-wrap items-end gap-3 text-sm">
    <x-select :label="__('Grade')" name="grade" :placeholder="__('Every grade')">
        @foreach ($grades as $grade)
            <option value="{{ $grade->id }}" @selected($gradeId === $grade->id)>{{ $grade->name }}</option>
        @endforeach
    </x-select>
    <label class="flex items-center gap-2 pb-2"><input type="checkbox" name="overdue" value="1" @checked($overdueOnly) class="rounded border-slate-300"> {{ __('Only overdue') }}</label>
    <x-button variant="secondary" size="sm">{{ __('Show') }}</x-button>
</form>
