<?php

namespace App\Domains\Academics\Actions;

use App\Domains\Academics\Models\EducationLevel;
use App\Domains\Academics\Models\Grade;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use Illuminate\Support\Facades\DB;

/**
 * Starting structure for a new school: Primary (Grades 1–8) and Secondary
 * (Grades 9–12). Schools can rename, add or remove levels and grades.
 * Nothing is created if the school already has education levels.
 */
class ApplyStructureTemplate
{
    public const TEMPLATE = [
        ['name' => 'Primary', 'code' => 'PRI', 'grades' => [1, 2, 3, 4, 5, 6, 7, 8]],
        ['name' => 'Secondary', 'code' => 'SEC', 'grades' => [9, 10, 11, 12]],
    ];

    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function handle(School $school): bool
    {
        return $this->currentSchool->run($school, function () {
            if (EducationLevel::exists()) {
                return false;
            }

            DB::transaction(function () {
                $sequence = 1;

                foreach (self::TEMPLATE as $levelIndex => $level) {
                    $educationLevel = EducationLevel::create([
                        'name' => $level['name'],
                        'code' => $level['code'],
                        'sequence' => $levelIndex + 1,
                    ]);

                    foreach ($level['grades'] as $number) {
                        Grade::create([
                            'education_level_id' => $educationLevel->id,
                            'name' => "Grade {$number}",
                            'grade_number' => $number,
                            'sequence' => $sequence++,
                        ]);
                    }
                }
            });

            return true;
        });
    }
}
