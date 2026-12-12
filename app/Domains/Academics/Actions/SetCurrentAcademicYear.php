<?php

namespace App\Domains\Academics\Actions;

use App\Domains\Academics\Enums\AcademicYearStatus;
use App\Domains\Academics\Models\AcademicYear;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetCurrentAcademicYear
{
    public function handle(AcademicYear $year): void
    {
        if ($year->status === AcademicYearStatus::Archived) {
            throw ValidationException::withMessages(['academic_year' => __('An archived year cannot be the current year.')]);
        }

        DB::transaction(function () use ($year) {
            AcademicYear::whereKeyNot($year->id)->where('is_current', true)->get()
                ->each(fn (AcademicYear $other) => $other->update(['is_current' => false]));

            $year->update([
                'is_current' => true,
                'status' => $year->status === AcademicYearStatus::Planned ? AcademicYearStatus::Active : $year->status,
            ]);
        });
    }
}
