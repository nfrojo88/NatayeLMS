<x-layouts.app :title="__('Students')">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <x-field :label="__('Search')" name="q" :value="$filters['q'] ?? null" :placeholder="__('Name or admission no.')" />
            <x-select :label="__('Status')" name="status" :placeholder="__('All')">
                @foreach (\App\Domains\People\Enums\StudentStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </x-select>
            @if ($sections->isNotEmpty())
                <x-select :label="__('Section (current year)')" name="section_id" :placeholder="__('All')">
                    @foreach ($sections as $section)
                        <option value="{{ $section->id }}" @selected(($filters['section_id'] ?? null) == $section->id)>{{ $section->label() }}</option>
                    @endforeach
                </x-select>
            @endif
            @if ($campuses->isNotEmpty())
                <x-select :label="__('Campus')" name="campus_id" :placeholder="__('All')">
                    @foreach ($campuses as $campus)
                        <option value="{{ $campus->id }}" @selected(($filters['campus_id'] ?? null) == $campus->id)>{{ $campus->name }}</option>
                    @endforeach
                </x-select>
            @endif
            <x-button>{{ __('Filter') }}</x-button>
        </form>
        @can('students.manage')
            <div class="flex gap-2">
                <a href="{{ route('school.students.promote') }}" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:border-indigo-400">{{ __('Promote') }}</a>
                <a href="{{ route('school.students.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">{{ __('Admit student') }}</a>
            </div>
        @endcan
    </div>

    @if ($students->isEmpty())
        <x-empty-state :title="array_filter($filters) ? __('No students match these filters') : __('No students yet')"
            :action="auth()->user()->can('students.manage') && ! array_filter($filters) ? route('school.students.create') : null" :action-label="__('Admit the first student')">
            @unless (array_filter($filters)) {{ __('Admit students one by one or import a CSV file.') }} @endunless
        </x-empty-state>
    @else
        <x-table :headers="[__('Admission no.'), __('Name'), __('Class'), __('Status')]">
            @foreach ($students as $student)
                <tr>
                    <td class="px-4 py-2 font-mono text-xs">{{ $student->admission_number }}</td>
                    <td class="px-4 py-2"><a href="{{ route('school.students.show', $student) }}" class="text-indigo-700 hover:underline">{{ $student->last_name }}, {{ $student->first_name }}</a></td>
                    <td class="px-4 py-2">{{ $student->activeEnrollment?->section->label() ?? '—' }}</td>
                    <td class="px-4 py-2">@include('school.students._status', ['status' => $student->status])</td>
                </tr>
            @endforeach
        </x-table>
        <div class="mt-4">{{ $students->links() }}</div>
    @endif
</x-layouts.app>
