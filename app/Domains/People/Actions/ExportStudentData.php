<?php

namespace App\Domains\People\Actions;

use App\Domains\Audit\AuditLogger;
use App\Domains\People\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Everything the school holds about one student, for a family's access
 * request (Decision #74). Read with the query builder so the export is the
 * stored data itself, limited to the student's own school.
 */
class ExportStudentData
{
    public const VERSION = 1;

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(Student $student): array
    {
        $school = (int) $student->school_id;
        $id = (int) $student->id;
        $where = fn (string $table) => DB::table($table)->where("{$table}.school_id", $school);

        $data = [
            'export' => [
                'format_version' => self::VERSION,
                'generated_at' => now()->toIso8601String(),
                'school' => DB::table('schools')->where('id', $school)->value('name'),
            ],
            'student' => $this->clean($where('students')->where('id', $id)
                ->first(['admission_number', 'first_name', 'middle_name', 'last_name', 'date_of_birth', 'gender', 'admission_date', 'status', 'created_at'])),
            'account' => $student->user_id === null ? null : $this->clean(DB::table('users')->where('id', $student->user_id)
                ->first(['name', 'email', 'phone', 'locale', 'last_login_at', 'created_at'])),
            'has_photo' => $student->photo_path !== null,
            'guardians' => $this->rows($where('student_guardians')
                ->join('guardians', 'guardians.id', '=', 'student_guardians.guardian_id')
                ->where('student_guardians.student_id', $id)
                ->get(['guardians.full_name', 'guardians.email', 'guardians.phone', 'guardians.address',
                    'student_guardians.relationship', 'student_guardians.is_primary', 'student_guardians.can_pick_up',
                    'student_guardians.can_view_academic', 'student_guardians.can_receive_notifications', 'student_guardians.verified_at'])),
            'status_history' => $this->rows($where('student_status_changes')->where('student_id', $id)->orderBy('changed_at')
                ->get(['from_status', 'to_status', 'reason', 'changed_at'])),
            'enrollments' => $this->rows($where('enrollments')
                ->join('academic_years', 'academic_years.id', '=', 'enrollments.academic_year_id')
                ->join('grades', 'grades.id', '=', 'enrollments.grade_id')
                ->leftJoin('sections', 'sections.id', '=', 'enrollments.section_id')
                ->where('enrollments.student_id', $id)->orderBy('enrollments.enrollment_date')
                ->get(['academic_years.name as academic_year', 'grades.name as grade', 'sections.name as section',
                    'enrollments.enrollment_date', 'enrollments.status', 'enrollments.exit_date'])),
            'attendance' => $this->rows($where('attendance_records')
                ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_records.attendance_session_id')
                ->leftJoin('class_offerings', 'class_offerings.id', '=', 'attendance_sessions.class_offering_id')
                ->leftJoin('subjects', 'subjects.id', '=', 'class_offerings.subject_id')
                ->where('attendance_records.student_id', $id)
                ->orderBy('attendance_sessions.attendance_date')
                ->get(['attendance_sessions.attendance_date as date', 'attendance_sessions.session_label', 'subjects.name as subject',
                    'attendance_records.status', 'attendance_records.minutes_late', 'attendance_records.remarks'])),
            'assignment_submissions' => $this->submissions($school, $id),
            'quiz_attempts' => $this->rows($where('assessment_attempts')
                ->join('assessments', 'assessments.id', '=', 'assessment_attempts.assessment_id')
                ->where('assessment_attempts.student_id', $id)->orderBy('assessment_attempts.started_at')
                ->get(['assessments.title as assessment', 'assessment_attempts.started_at', 'assessment_attempts.submitted_at',
                    'assessment_attempts.status', 'assessment_attempts.total_score'])),
            'marks' => $this->rows($where('assessment_marks')
                ->join('assessments', 'assessments.id', '=', 'assessment_marks.assessment_id')
                ->where('assessment_marks.student_id', $id)->orderBy('assessment_marks.created_at')
                ->get(['assessments.title as assessment', 'assessments.assessment_type', 'assessments.max_score',
                    'assessment_marks.score', 'assessment_marks.is_absent', 'assessment_marks.remark'])),
            'subject_results' => $this->rows($where('student_subject_results')
                ->join('class_offerings', 'class_offerings.id', '=', 'student_subject_results.class_offering_id')
                ->join('subjects', 'subjects.id', '=', 'class_offerings.subject_id')
                ->join('terms', 'terms.id', '=', 'student_subject_results.term_id')
                ->where('student_subject_results.student_id', $id)->orderBy('terms.start_date')
                ->get(['terms.name as term', 'subjects.name as subject', 'student_subject_results.raw_score',
                    'student_subject_results.maximum_score', 'student_subject_results.percentage', 'student_subject_results.grade_label',
                    'student_subject_results.teacher_remark', 'student_subject_results.status', 'student_subject_results.published_at'])),
            'report_cards' => $this->reportCards($school, $id),
            'year_end_decisions' => $this->rows(DB::table('year_end_decisions')->where('year_end_decisions.school_id', $school)
                ->join('academic_years', 'academic_years.id', '=', 'year_end_decisions.academic_year_id')
                ->where('year_end_decisions.student_id', $id)->orderBy('academic_years.start_date')
                ->get(['academic_years.name as academic_year', 'year_end_decisions.outcome', 'year_end_decisions.average', 'year_end_decisions.note', 'year_end_decisions.updated_at'])),
            'report_card_comments' => $this->rows(DB::table('report_card_comments')->where('report_card_comments.school_id', $school)
                ->join('terms', 'terms.id', '=', 'report_card_comments.term_id')
                ->where('report_card_comments.student_id', $id)->orderBy('terms.start_date')
                ->get(['terms.name as term', 'report_card_comments.conduct', 'report_card_comments.comment', 'report_card_comments.updated_at'])),
            'health' => $this->clean($where('student_health_records')->where('student_id', $id)
                ->first(['allergies', 'conditions', 'medications', 'emergency_plan', 'blood_group', 'updated_at'])),
            'behaviour_notes' => $this->rows($where('behaviour_notes')->where('student_id', $id)->orderBy('noted_on')
                ->get(['noted_on', 'kind', 'category', 'note', 'shared_with_family', 'created_at'])),
            'school_bus' => $this->clean(DB::table('bus_riders')->where('bus_riders.school_id', $school)
                ->join('bus_routes', 'bus_routes.id', '=', 'bus_riders.bus_route_id')
                ->leftJoin('bus_stops', 'bus_stops.id', '=', 'bus_riders.bus_stop_id')
                ->where('bus_riders.student_id', $id)
                ->first(['bus_routes.name as route', 'bus_stops.name as stop', 'bus_stops.morning_time', 'bus_stops.afternoon_time'])),
            'clubs' => $this->rows(DB::table('club_members')->where('club_members.school_id', $school)
                ->join('clubs', 'clubs.id', '=', 'club_members.club_id')
                ->where('club_members.student_id', $id)->orderBy('clubs.name')
                ->get(['clubs.name as club', 'club_members.created_at as joined_at'])),
            'library_loans' => $this->rows(DB::table('library_loans')->where('library_loans.school_id', $school)
                ->join('library_books', 'library_books.id', '=', 'library_loans.library_book_id')
                ->where('library_loans.student_id', $id)->orderBy('library_loans.lent_on')
                ->get(['library_books.title', 'library_loans.lent_on', 'library_loans.due_on', 'library_loans.returned_on'])),
            'pickup_contacts' => $this->rows($where('pickup_contacts')->where('student_id', $id)->orderBy('full_name')
                ->get(['full_name', 'relationship', 'phone', 'note', 'created_at'])),
            'early_departures' => $this->rows($where('early_departures')->where('student_id', $id)->orderBy('left_at')
                ->get(['left_at', 'collected_by', 'on_pickup_list', 'reason'])),
        ];

        $this->audit->record('exported', $student, null, ['export' => 'student_data']);

        return $data;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function submissions(int $school, int $student): array
    {
        $submissions = DB::table('assignment_submissions')->where('assignment_submissions.school_id', $school)
            ->join('assignments', 'assignments.id', '=', 'assignment_submissions.assignment_id')
            ->leftJoin('assignment_grades', 'assignment_grades.submission_id', '=', 'assignment_submissions.id')
            ->where('assignment_submissions.student_id', $student)->orderBy('assignment_submissions.submitted_at')
            ->get(['assignment_submissions.id', 'assignments.title as assignment', 'assignment_submissions.attempt_number',
                'assignment_submissions.submitted_at', 'assignment_submissions.is_late', 'assignment_submissions.text_response',
                'assignment_grades.score', 'assignment_grades.feedback', 'assignment_grades.released_at as grade_released_at']);

        $files = DB::table('submission_files')->where('school_id', $school)
            ->whereIn('submission_id', $submissions->pluck('id'))
            ->get(['submission_id', 'original_filename', 'mime_type', 'file_size'])
            ->groupBy('submission_id');

        return $submissions->map(function (object $row) use ($files): array {
            $out = (array) $row;
            // File contents are not included; the school sends copies on request.
            $out['files'] = $this->rows(($files[$row->id] ?? collect())->map(fn ($f) => (object) collect((array) $f)->except('submission_id')->all()));
            unset($out['id']);

            return $out;
        })->values()->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function reportCards(int $school, int $student): array
    {
        $cards = DB::table('report_cards')->where('report_cards.school_id', $school)
            ->join('terms', 'terms.id', '=', 'report_cards.term_id')
            ->join('academic_years', 'academic_years.id', '=', 'report_cards.academic_year_id')
            ->where('report_cards.student_id', $student)->orderBy('terms.start_date')
            ->get(['report_cards.id', 'academic_years.name as academic_year', 'terms.name as term',
                'report_cards.status', 'report_cards.summary_json', 'report_cards.published_at']);

        $items = DB::table('report_card_items')->where('report_card_items.school_id', $school)
            ->join('subjects', 'subjects.id', '=', 'report_card_items.subject_id')
            ->whereIn('report_card_id', $cards->pluck('id'))
            ->get(['report_card_id', 'subjects.name as subject', 'report_card_items.score', 'report_card_items.grade_label', 'report_card_items.remark'])
            ->groupBy('report_card_id');

        return $cards->map(function (object $card) use ($items): array {
            $out = (array) $card;
            $out['summary'] = $card->summary_json === null ? null : json_decode($card->summary_json, true);
            $out['subjects'] = $this->rows(($items[$card->id] ?? collect())->map(fn ($i) => (object) collect((array) $i)->except('report_card_id')->all()));
            unset($out['id'], $out['summary_json']);

            return $out;
        })->values()->all();
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return list<array<string, mixed>>
     */
    private function rows(Collection $rows): array
    {
        return $rows->map(fn (object $row) => (array) $row)->values()->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function clean(?object $row): ?array
    {
        return $row === null ? null : (array) $row;
    }
}
