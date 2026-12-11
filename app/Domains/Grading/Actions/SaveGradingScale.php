<?php

namespace App\Domains\Grading\Actions;

use App\Domains\Grading\Models\GradingScale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Bands must cover 0–100 % without overlapping, so every result gets a grade.
 */
class SaveGradingScale
{
    /**
     * @param  list<array{label?: string|null, min_percent?: string|float|null, max_percent?: string|float|null, grade_point?: string|float|null, remark?: string|null}>  $bands
     */
    public function handle(string $name, array $bands, ?GradingScale $scale = null): GradingScale
    {
        $clean = collect($bands)
            ->filter(fn ($b) => filled($b['label'] ?? null))
            ->map(fn ($b) => [
                'label' => trim((string) $b['label']),
                'min_percent' => round((float) ($b['min_percent'] ?? 0), 2),
                'max_percent' => round((float) ($b['max_percent'] ?? 0), 2),
                'grade_point' => isset($b['grade_point']) && $b['grade_point'] !== '' ? (float) $b['grade_point'] : null,
                'remark' => filled($b['remark'] ?? null) ? trim((string) $b['remark']) : null,
            ])
            ->sortBy('min_percent')
            ->values();

        $this->validate($clean->all());

        return DB::transaction(function () use ($name, $clean, $scale) {
            $scale ??= new GradingScale(['is_default' => ! GradingScale::exists()]);
            $scale->fill(['name' => $name])->save();

            $scale->bands()->delete();
            foreach ($clean as $band) {
                $scale->bands()->create($band);
            }

            return $scale->load('bands');
        });
    }

    public function makeDefault(GradingScale $scale): void
    {
        DB::transaction(function () use ($scale) {
            GradingScale::whereKeyNot($scale->id)->where('is_default', true)->update(['is_default' => false]);
            $scale->update(['is_default' => true]);
        });
    }

    /**
     * @param  list<array{label: string, min_percent: float, max_percent: float}>  $bands  sorted by min_percent
     */
    private function validate(array $bands): void
    {
        $fail = fn (string $message) => throw ValidationException::withMessages(['bands' => $message]);

        if (count($bands) < 2) {
            $fail('Add at least two bands.');
        }

        if (count(array_unique(array_column($bands, 'label'))) !== count($bands)) {
            $fail('Each band needs a different label.');
        }

        foreach ($bands as $i => $band) {
            if ($band['min_percent'] < 0 || $band['max_percent'] > 100 || $band['min_percent'] > $band['max_percent']) {
                $fail("Band {$band['label']}: percentages must be between 0 and 100, minimum not above maximum.");
            }

            if ($i > 0 && $band['min_percent'] <= $bands[$i - 1]['max_percent']) {
                $fail("Bands {$bands[$i - 1]['label']} and {$band['label']} overlap.");
            }

            if ($i > 0 && $band['min_percent'] - $bands[$i - 1]['max_percent'] > 0.011) {
                $fail("There is a gap between bands {$bands[$i - 1]['label']} and {$band['label']}.");
            }
        }

        if ($bands[0]['min_percent'] != 0.0 || end($bands)['max_percent'] != 100.0) {
            $fail('The bands must start at 0 % and end at 100 %.');
        }
    }
}
