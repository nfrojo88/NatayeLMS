<?php

namespace App\Http\Controllers\School\Students;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Section;
use App\Domains\Attendance\Enums\AttendanceSessionStatus;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\People\Actions\AdmitStudent;
use App\Domains\People\Actions\ExportStudentData;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\Campus;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Tenancy\Rules\InSchool;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(StudentStatus::class)],
            'section_id' => ['nullable', 'integer'],
            'campus_id' => ['nullable', 'integer'],
        ]);

        $students = Student::query()
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where(fn (Builder $q) => $q
                ->where('admission_number', 'like', "%{$term}%")
                ->orWhere('first_name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%")))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['section_id'] ?? null, fn (Builder $q, int $sectionId) => $q
                ->whereHas('activeEnrollment', fn (Builder $q) => $q->where('section_id', $sectionId)))
            ->when($filters['campus_id'] ?? null, fn (Builder $q, int $campusId) => $q->where('campus_id', $campusId))
            ->with(['activeEnrollment.section.grade', 'campus'])
            ->orderBy('last_name')->orderBy('first_name')
            ->paginate(25)
            ->withQueryString();

        return view('school.students.index', [
            'students' => $students,
            'filters' => $filters,
            'sections' => $this->currentYearSections(),
            'campuses' => self::campusChoices(null),
        ]);
    }

    /**
     * Active campuses (plus the current one), or none when campuses are off.
     *
     * @return Collection<int, Campus>
     */
    public static function campusChoices(?int $currentId): Collection
    {
        if (! app(CurrentSchool::class)->require()->setting('campuses_enabled')) {
            return collect();
        }

        return Campus::where(fn ($q) => $q->where('status', Campus::ACTIVE)->when($currentId, fn ($q) => $q->orWhere('id', $currentId)))
            ->orderBy('name')->get();
    }

    public function create(): View
    {
        return view('school.students.create', ['sections' => $this->currentYearSections()]);
    }

    public function store(Request $request, AdmitStudent $admitStudent): RedirectResponse
    {
        $data = $request->validate([
            'admission_number' => ['required', 'string', 'max:50'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'string', 'max:20'],
            'admission_date' => ['nullable', 'date'],
            'section_id' => ['nullable', 'integer', InSchool::exists('sections')],
            'student_email' => ['nullable', 'email', 'max:255'],
            'guardian_name' => ['nullable', 'required_with:guardian_phone,guardian_email', 'string', 'max:255'],
            'guardian_relationship' => ['nullable', 'required_with:guardian_name', 'string', 'max:50'],
            'guardian_phone' => ['nullable', 'string', 'max:32'],
            'guardian_email' => ['nullable', 'email', 'max:255'],
        ]);

        $guardian = empty($data['guardian_name']) ? null : [
            'full_name' => $data['guardian_name'],
            'relationship' => $data['guardian_relationship'],
            'phone' => $data['guardian_phone'] ?? null,
            'email' => $data['guardian_email'] ?? null,
            'is_primary' => true,
        ];

        $student = $admitStudent->handle(
            $data,
            isset($data['section_id']) ? Section::findOrFail($data['section_id']) : null,
            $guardian,
            $data['student_email'] ?? null,
        );

        return redirect()->route('school.students.show', $student)->with('status', __(':student was admitted.', ['student' => $student->fullName()]));
    }

    public function show(Request $request, Student $student): View
    {
        $student->load([
            'enrollments' => fn ($q) => $q->with(['academicYear', 'section.grade'])->orderByDesc('enrollment_date')->orderByDesc('id'),
            'guardianLinks.guardian',
            'guardianLinks.verifiedBy',
            'statusChanges.changedBy',
            'user',
        ]);

        $active = $student->enrollments->firstWhere('status', EnrollmentStatus::Active);

        return view('school.students.show', [
            'student' => $student,
            // Guardians' sign-ins, for account help (Decision #76).
            'guardianMemberships' => $request->user()->cannot('guardians.manage') ? collect()
                : SchoolMembership::whereIn('user_id', $student->guardianLinks->pluck('guardian.user_id')->filter())->get()->keyBy('user_id'),
            // The student's own sign-in, for account help (Decision #76).
            'accountMembership' => $student->user_id === null || $request->user()->cannot('students.manage') ? null
                : SchoolMembership::where('user_id', $student->user_id)->with('user')->first(),
            'activeEnrollment' => $active,
            'attendance' => $active === null ? collect() : AttendanceRecord::where('student_id', $student->id)
                ->whereHas('session', fn ($q) => $q->where('academic_year_id', $active->academic_year_id)
                    ->where('status', '!=', AttendanceSessionStatus::Draft))
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'sections' => $this->currentYearSections(),
            'sameGradeSections' => $active === null ? collect() : Section::where('academic_year_id', $active->academic_year_id)
                ->where('grade_id', $active->grade_id)->whereKeyNot($active->section_id)->with('grade')->orderBy('name')->get(),
        ]);
    }

    public function edit(Student $student): View
    {
        return view('school.students.edit', ['student' => $student, 'campuses' => self::campusChoices($student->campus_id)]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'admission_number' => ['required', 'string', 'max:50', InSchool::unique('students', 'admission_number')->ignore($student->id)],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'string', 'max:20'],
            'admission_date' => ['nullable', 'date'],
            'campus_id' => ['nullable', 'integer', InSchool::exists('campuses')],
        ]);

        if (! array_key_exists('campus_id', $data)) {
            unset($data['campus_id']); // campuses turned off: keep the current one
        }

        $student->update($data);

        return redirect()->route('school.students.show', $student)->with('status', __('Student details saved.'));
    }

    /**
     * Sections of the current academic year, for placement drop-downs.
     *
     * @return Collection<int, Section>
     */
    private function currentYearSections(): Collection
    {
        $year = AcademicYear::where('is_current', true)->first();

        if ($year === null) {
            return collect();
        }

        return Section::where('academic_year_id', $year->id)
            ->with(['grade', 'academicYear'])
            ->get()
            ->sortBy([fn ($a, $b) => $a->grade->sequence <=> $b->grade->sequence, ['name', 'asc']])
            ->values();
    }

    /**
     * A JSON copy of what the school holds about the student, for a family's
     * request to see their data (Decision #74). Recorded in the audit log.
     */
    public function export(Student $student, ExportStudentData $export): Response
    {
        $json = json_encode($export->handle($student), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $name = 'student-'.preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $student->admission_number).'-'.now()->format('Y-m-d').'.json';

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
