<?php

namespace App\Domains\Access;

/**
 * Every permission code in Nataye LMS, grouped by module.
 *
 * Codes are declared up front for all planned modules so that system roles
 * are defined once; screens for later modules arrive in later phases.
 * Run `php artisan db:seed --class=AccessSeeder` after changing this list.
 */
final class PermissionRegistry
{
    /**
     * @var array<string, array<string, string>> module => [code => name]
     */
    public const PERMISSIONS = [
        'school' => [
            'school.settings.manage' => 'Manage school profile and settings',
            'school.audit.view' => 'View the school audit log',
        ],
        'staff' => [
            'staff.view' => 'View staff members',
            'staff.invite' => 'Invite staff members',
            'staff.manage' => 'Change staff roles and suspend access',
            'staff_attendance.manage' => 'Keep the daily staff attendance register',
        ],
        'academics' => [
            'academics.view' => 'View academic structure',
            'academics.manage' => 'Manage academic years, terms, grades, sections and subjects',
        ],
        'students' => [
            'students.view' => 'View student records',
            'students.manage' => 'Admit, enroll and update students',
            'guardians.manage' => 'Manage and verify guardians',
            'behaviour.manage' => 'Record and remove behaviour notes for any student',
        ],
        'activities' => [
            'clubs.manage' => 'Set up clubs and activities and choose their leaders',
        ],
        'facilities' => [
            'rooms.manage' => 'Set up rooms staff can book and cancel any booking',
        ],
        'visitors' => [
            'visitors.manage' => 'Sign visitors in and out at reception',
        ],
        'transport' => [
            'transport.manage' => 'Manage bus routes and which students take them',
        ],
        'fees' => [
            'fees.manage' => 'Charge school fees, record payments and give receipts',
        ],
        'library' => [
            'library.manage' => 'Keep the library catalogue and lend books to students',
        ],
        'timetable' => [
            'timetable.view' => 'View timetables',
            'timetable.manage' => 'Manage timetables',
            'leave.approve' => 'Approve or decline staff leave requests',
        ],
        'attendance' => [
            'attendance.record' => 'Record attendance for assigned classes',
            'attendance.approve' => 'Approve and correct attendance',
            'attendance.view_all' => 'View attendance for all classes',
        ],
        'learning' => [
            'courses.manage' => 'Create and publish course content for assigned classes',
            'courses.manage_all' => 'Manage course content for all classes',
            'videos.manage' => 'Add videos to the school video library',
            'videos.moderate' => 'Review video reports and block or restore videos',
        ],
        'assessment' => [
            'assignments.manage' => 'Create and grade assignments for assigned classes',
            'assessments.manage' => 'Create and mark assessments for assigned classes',
            'results.approve' => 'Approve, publish and correct results',
            'grading.manage' => 'Manage grading scales',
            'report_cards.manage' => 'Generate and publish report cards',
        ],
        'communication' => [
            'announcements.manage' => 'Publish school announcements',
            'announcements.class' => 'Publish class announcements',
            'messages.send' => 'Message the guardians of students they teach (or of any student, with students.view)',
            'messages.review' => 'Review reported messages and hide them',
        ],
        'reports' => [
            'reports.view' => 'View school reports',
        ],
        'calendar' => [
            'calendar.manage' => 'Add and change school calendar events (holidays, closures, exams, events)',
        ],
    ];

    /**
     * @return list<string>
     */
    public static function codes(): array
    {
        return array_keys(array_merge(...array_values(self::PERMISSIONS)));
    }

    public static function exists(string $code): bool
    {
        return in_array($code, self::codes(), true);
    }
}
