<?php

namespace App\Domains\Imports\Importers;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Grade;
use App\Domains\Academics\Models\Section;
use App\Domains\People\Actions\AdmitStudent;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * One row = one student, optionally placed in a section of the current
 * academic year and linked to one guardian.
 */
class StudentImporter implements RowImporter
{
    public function __construct(private readonly AdmitStudent $admitStudent) {}

    public static function requiredColumns(): array
    {
        return ['admission_number', 'first_name', 'last_name'];
    }

    public static function columns(): array
    {
        return [
            'admission_number', 'first_name', 'middle_name', 'last_name', 'date_of_birth', 'gender',
            'admission_date', 'grade', 'section', 'guardian_name', 'guardian_relationship',
            'guardian_phone', 'guardian_email', 'student_email',
        ];
    }

    public function import(array $row): void
    {
        $data = Validator::make($row, [
            'admission_number' => ['required', 'string', 'max:50'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'gender' => ['nullable', 'string', 'max:20'],
            'admission_date' => ['nullable', 'date_format:Y-m-d'],
            'grade' => ['nullable', 'required_with:section', 'string'],
            'section' => ['nullable', 'required_with:grade', 'string'],
            'guardian_name' => ['nullable', 'required_with:guardian_phone,guardian_email', 'string', 'max:255'],
            'guardian_relationship' => ['nullable', 'string', 'max:50'],
            'guardian_phone' => ['nullable', 'string', 'max:32'],
            'guardian_email' => ['nullable', 'email', 'max:255'],
            'student_email' => ['nullable', 'email', 'max:255'],
        ])->validate();

        $section = null;

        if (! empty($data['grade'])) {
            $year = AcademicYear::where('is_current', true)->first()
                ?? throw ValidationException::withMessages(['grade' => __('Set a current academic year before importing class placements.')]);

            $grade = Grade::where('name', $data['grade'])->first()
                ?? throw ValidationException::withMessages(['grade' => __('Unknown grade ":grade".', ['grade' => $data['grade']])]);

            $section = Section::where('academic_year_id', $year->id)->where('grade_id', $grade->id)->where('name', $data['section'])->first()
                ?? throw ValidationException::withMessages(['section' => __('No section ":section" in :grade for :year.', ['section' => $data['section'], 'grade' => $grade->name, 'year' => $year->name])]);
        }

        $guardian = empty($data['guardian_name']) ? null : [
            'full_name' => $data['guardian_name'],
            'relationship' => $data['guardian_relationship'] ?? 'Guardian',
            'phone' => $data['guardian_phone'] ?? null,
            'email' => $data['guardian_email'] ?? null,
            'is_primary' => true,
        ];

        $this->admitStudent->handle($data, $section, $guardian, $data['student_email'] ?? null);
    }
}
