<?php

namespace App\Domains\Access;

/**
 * Roles every school starts with (Blueprint §5.2).
 *
 * Platform Super Admin is not a school role: it is the users.is_platform_admin flag.
 */
final class SystemRoles
{
    public const SCHOOL_ADMIN = 'school_admin';

    public const REGISTRAR = 'registrar';

    public const ACADEMIC_DIRECTOR = 'academic_director';

    public const TEACHER = 'teacher';

    public const ACCOUNTANT = 'accountant';

    public const STUDENT = 'student';

    public const PARENT = 'parent';

    /**
     * @return array<string, array{name: string, description: string, permissions: list<string>}>
     */
    public static function definitions(): array
    {
        return [
            self::SCHOOL_ADMIN => [
                'name' => 'School Admin',
                'description' => 'Manages one school and its configuration.',
                'permissions' => PermissionRegistry::codes(),
            ],
            self::REGISTRAR => [
                'name' => 'Registrar',
                'description' => 'Manages student records, admissions and enrollment.',
                'permissions' => [
                    'staff.view', 'academics.view', 'students.view', 'students.manage',
                    'guardians.manage', 'timetable.view', 'reports.view', 'messages.send', 'library.manage', 'transport.manage', 'visitors.manage', 'staff_attendance.manage',
                ],
            ],
            self::ACADEMIC_DIRECTOR => [
                'name' => 'Academic Director',
                'description' => 'Manages academic structure and oversight.',
                'permissions' => [
                    'staff.view', 'academics.view', 'academics.manage', 'students.view',
                    'timetable.view', 'timetable.manage', 'attendance.approve', 'attendance.view_all',
                    'courses.manage_all', 'videos.manage', 'videos.moderate', 'results.approve', 'grading.manage', 'report_cards.manage', 'behaviour.manage', 'clubs.manage', 'leave.approve', 'rooms.manage', 'staff_attendance.manage',
                    'announcements.manage', 'reports.view', 'messages.send', 'calendar.manage',
                ],
            ],
            self::TEACHER => [
                'name' => 'Teacher',
                'description' => 'Teaches assigned classes: lessons, attendance, assignments and grading.',
                'permissions' => [
                    'academics.view', 'timetable.view', 'attendance.record', 'courses.manage', 'videos.manage',
                    'assignments.manage', 'assessments.manage', 'announcements.class', 'messages.send',
                ],
            ],
            self::ACCOUNTANT => [
                'name' => 'Accountant',
                'description' => 'Charges school fees, records payments and gives receipts.',
                'permissions' => ['students.view', 'fees.manage'],
            ],
            self::STUDENT => [
                'name' => 'Student',
                'description' => 'Accesses own classes, learning content, tasks and results.',
                'permissions' => [],
            ],
            self::PARENT => [
                'name' => 'Parent / Guardian',
                'description' => 'Accesses verified linked children only.',
                'permissions' => [],
            ],
        ];
    }

    /**
     * Roles that staff can be invited with from the staff screen.
     *
     * @return list<string>
     */
    public static function staffRoleCodes(): array
    {
        return [self::SCHOOL_ADMIN, self::REGISTRAR, self::ACADEMIC_DIRECTOR, self::TEACHER, self::ACCOUNTANT];
    }
}
