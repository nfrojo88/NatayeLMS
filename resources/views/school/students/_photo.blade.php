{{-- A student's photo, or their initials. $student, optional $size (Tailwind classes). --}}
@if ($student->photo_path)
    <img src="{{ route('school.students.photo', ['student' => $student, 'v' => $student->updated_at?->timestamp]) }}" alt="{{ $student->fullName() }}"
         class="{{ $size ?? 'h-10 w-10' }} shrink-0 rounded-full border border-slate-200 object-cover">
@else
    <span class="{{ $size ?? 'h-10 w-10' }} inline-flex shrink-0 items-center justify-center rounded-full bg-indigo-100 font-medium text-indigo-700" aria-hidden="true">{{ mb_substr($student->first_name, 0, 1) }}{{ mb_substr($student->last_name, 0, 1) }}</span>
@endif
