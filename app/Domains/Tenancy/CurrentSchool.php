<?php

namespace App\Domains\Tenancy;

use App\Domains\Tenancy\Exceptions\MissingSchoolContext;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;

/**
 * Holds the school (tenant) the current request or job is acting for,
 * and the signed-in user's membership in that school.
 */
class CurrentSchool
{
    private ?School $school = null;

    private ?SchoolMembership $membership = null;

    public function set(School $school, ?SchoolMembership $membership = null): void
    {
        $this->school = $school;
        $this->membership = $membership;
    }

    public function forget(): void
    {
        $this->school = null;
        $this->membership = null;
    }

    public function has(): bool
    {
        return $this->school !== null;
    }

    public function get(): ?School
    {
        return $this->school;
    }

    public function id(): ?int
    {
        return $this->school?->id;
    }

    public function require(string $context = 'school-owned data'): School
    {
        return $this->school ?? throw MissingSchoolContext::forModel($context);
    }

    public function membership(): ?SchoolMembership
    {
        return $this->membership;
    }

    /**
     * Run a callback as the given school (for jobs, commands and seeders),
     * restoring the previous context afterwards.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function run(School $school, callable $callback): mixed
    {
        [$previousSchool, $previousMembership] = [$this->school, $this->membership];
        $this->set($school);

        try {
            return $callback();
        } finally {
            $this->school = $previousSchool;
            $this->membership = $previousMembership;
        }
    }
}
