<?php

namespace App\Domains\Grading\Actions;

use App\Domains\Grading\Models\GradingScale;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use Illuminate\Support\Facades\DB;

/**
 * A default percentage → letter scale for a new school (Build Plan §4).
 * Schools can edit it or add their own.
 */
class ApplyGradingTemplate
{
    public const BANDS = [
        ['A', 90, 100, 4.0, 'Excellent'],
        ['B', 80, 89.99, 3.0, 'Very good'],
        ['C', 70, 79.99, 2.0, 'Good'],
        ['D', 60, 69.99, 1.0, 'Satisfactory'],
        ['F', 0, 59.99, 0.0, 'Needs improvement'],
    ];

    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function handle(School $school): ?GradingScale
    {
        return $this->currentSchool->run($school, function () {
            if (GradingScale::exists()) {
                return null;
            }

            return DB::transaction(function () {
                $scale = GradingScale::create(['name' => 'Letter grades (A–F)', 'is_default' => true]);

                foreach (self::BANDS as [$label, $min, $max, $point, $remark]) {
                    $scale->bands()->create([
                        'label' => $label, 'min_percent' => $min, 'max_percent' => $max, 'grade_point' => $point, 'remark' => $remark,
                    ]);
                }

                return $scale;
            });
        });
    }
}
