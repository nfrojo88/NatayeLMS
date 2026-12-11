<?php

namespace Tests\Unit;

use App\Domains\Tenancy\Enums\SchoolStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SchoolStatusTest extends TestCase
{
    /**
     * @return array<string, array{SchoolStatus, SchoolStatus, bool}>
     */
    public static function transitions(): array
    {
        return [
            'pending to active' => [SchoolStatus::Pending, SchoolStatus::Active, true],
            'pending to suspended' => [SchoolStatus::Pending, SchoolStatus::Suspended, false],
            'active to suspended' => [SchoolStatus::Active, SchoolStatus::Suspended, true],
            'suspended to active' => [SchoolStatus::Suspended, SchoolStatus::Active, true],
            'archived to active' => [SchoolStatus::Archived, SchoolStatus::Active, false],
        ];
    }

    #[DataProvider('transitions')]
    public function test_transitions(SchoolStatus $from, SchoolStatus $to, bool $allowed): void
    {
        $this->assertSame($allowed, $from->canTransitionTo($to));
    }

    public function test_only_pending_and_active_schools_allow_member_access(): void
    {
        $this->assertTrue(SchoolStatus::Pending->allowsMemberAccess());
        $this->assertTrue(SchoolStatus::Active->allowsMemberAccess());
        $this->assertFalse(SchoolStatus::Suspended->allowsMemberAccess());
        $this->assertFalse(SchoolStatus::Archived->allowsMemberAccess());
    }
}
