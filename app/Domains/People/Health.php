<?php

namespace App\Domains\People;

use App\Domains\Audit\AuditLogger;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentHealth;
use App\Domains\Tenancy\CurrentSchool;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Health and emergency information (Decision #103): who may read and change
 * it, saving changes, and the alerts shown on registers.
 */
class Health
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly Behaviour $behaviour,
        private readonly AuditLogger $audit,
    ) {}

    /** Staff with students.view, and teachers of the student's section or its homeroom teacher. */
    public function staffCanView(Student $student): bool
    {
        return (bool) $this->currentSchool->membership()?->hasPermission('students.view')
            || $this->behaviour->teachesStudent($student);
    }

    public function staffCanEdit(): bool
    {
        return (bool) $this->currentSchool->membership()?->hasPermission('students.manage');
    }

    public function record(Student $student): StudentHealth
    {
        return StudentHealth::firstOrNew(['student_id' => $student->id]);
    }

    /** Staff reads are recorded, as this is sensitive information. */
    public function logView(Student $student): void
    {
        $this->audit->record('viewed', $student, null, ['record' => 'health']);
    }

    /**
     * @return array<string, ?string>
     */
    public static function validated(Request $request): array
    {
        $data = $request->validate([
            'allergies' => ['nullable', 'string', 'max:'.StudentHealth::MAX_LENGTH],
            'conditions' => ['nullable', 'string', 'max:'.StudentHealth::MAX_LENGTH],
            'medications' => ['nullable', 'string', 'max:'.StudentHealth::MAX_LENGTH],
            'emergency_plan' => ['nullable', 'string', 'max:'.StudentHealth::MAX_LENGTH],
            'blood_group' => ['nullable', Rule::in(StudentHealth::BLOOD_GROUPS)],
        ]);

        return collect(StudentHealth::FIELDS)->mapWithKeys(fn (string $f) => [$f => filled($data[$f] ?? null) ? trim((string) $data[$f]) : null])->all();
    }

    /**
     * Save the record; an empty form removes it. Returns false when nothing changed.
     *
     * @param  array<string, ?string>  $data
     */
    public function save(Student $student, array $data, User $by): bool
    {
        $health = $this->record($student);
        $health->fill($data);

        if (! $health->isDirty()) {
            return false;
        }

        if ($health->isEmpty()) {
            $health->exists && $health->delete();

            return true;
        }

        $health->updated_by_user_id = $by->id;
        $health->save();

        return true;
    }

    /**
     * Health records with an allergy or condition, keyed by student.
     *
     * @param  iterable<int>  $studentIds
     * @return Collection<int, StudentHealth>
     */
    public function alerts(iterable $studentIds): Collection
    {
        return StudentHealth::whereIn('student_id', collect($studentIds))->get()
            ->filter(fn (StudentHealth $h) => $h->hasAlert())
            ->keyBy('student_id');
    }
}
