<?php

namespace App\Domains\Tenancy\Actions;

use App\Domains\Tenancy\Enums\SchoolStatus;
use App\Domains\Tenancy\Models\School;
use Illuminate\Validation\ValidationException;

class ChangeSchoolStatus
{
    public function handle(School $school, SchoolStatus $target): void
    {
        if (! $school->status->canTransitionTo($target)) {
            throw ValidationException::withMessages([
                'status' => "A {$school->status->value} school cannot be changed to {$target->value}.",
            ]);
        }

        $school->update(['status' => $target]);
    }
}
