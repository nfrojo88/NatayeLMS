<?php

namespace App\Domains\Academics\Actions;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\Term;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class CreateTerm
{
    public function handle(AcademicYear $year, string $name, Carbon $start, Carbon $end): Term
    {
        if ($start->lt($year->start_date) || $end->gt($year->end_date)) {
            throw ValidationException::withMessages(['start_date' => __('A term must fall within its academic year.')]);
        }

        $overlaps = $year->terms()
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages(['start_date' => __('Terms in the same year cannot overlap.')]);
        }

        return Term::create([
            'academic_year_id' => $year->id,
            'name' => $name,
            'start_date' => $start,
            'end_date' => $end,
            'sequence' => (int) $year->terms()->max('sequence') + 1,
        ]);
    }
}
