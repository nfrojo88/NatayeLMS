<?php

namespace App\Domains\Tenancy\Exceptions;

use RuntimeException;

class CrossSchoolWrite extends RuntimeException
{
    public static function forModel(string $model, int $modelSchoolId, int $currentSchoolId): self
    {
        return new self("Refusing to write [{$model}] for school {$modelSchoolId} while the current school is {$currentSchoolId}.");
    }
}
