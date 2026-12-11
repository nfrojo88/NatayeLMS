<?php

namespace App\Domains\Tenancy\Exceptions;

use RuntimeException;

/**
 * Thrown when school-owned data is read or written without a current school.
 *
 * Tenancy fails closed: code that genuinely needs to work across schools must
 * opt out explicitly with withoutGlobalScope(SchoolScope::class).
 */
class MissingSchoolContext extends RuntimeException
{
    public static function forModel(string $model): self
    {
        return new self("No current school is set while accessing [{$model}].");
    }
}
