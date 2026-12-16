<?php

namespace Tests\Feature\Privacy;

use App\Domains\Assignments\Models\SubmissionFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsAssessmentClass;
use Tests\TestCase;

class RetentionCommandTest extends TestCase
{
    use BuildsAssessmentClass;

    /** @var array<string, int> */
    private array $old = [];

    /** @var array<string, int> */
    private array $recent = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildClass();
        Storage::fake(SubmissionFile::DISK);

        $this->seedRecords('old', Carbon::parse('2017-03-01 10:00:00'));
        $this->seedRecords('recent', Carbon::parse('2026-11-02 10:00:00'));
    }

    private function seedRecords(string $set, Carbon $at): void
    {
        $insert = fn (string $table, array $values) => DB::table($table)->insertGetId(
            ['school_id' => $this->school->id, 'created_at' => $at, 'updated_at' => $at] + $values
        );

        $ids = [];
        $ids['session'] = $insert('attendance_sessions', [
            'academic_year_id' => $this->year->id, 'class_offering_id' => $this->offering->id,
            'attendance_date' => $at->toDateString(), 'status' => 'approved',
        ]);
        $ids['record'] = $insert('attendance_records', ['attendance_session_id' => $ids['session'], 'student_id' => $this->student->id, 'status' => 'present']);

        $assignment = $insert('assignments', ['class_offering_id' => $this->offering->id, 'title' => "Essay {$set}", 'max_score' => 10, 'status' => 'published']);
        $ids['submission'] = $insert('assignment_submissions', [
            'assignment_id' => $assignment, 'student_id' => $this->student->id, 'attempt_number' => 1,
            'text_response' => "My {$set} answer", 'submitted_at' => $at,
        ]);
        Storage::disk(SubmissionFile::DISK)->put("{$set}/work.pdf", 'pdf');
        $ids['file'] = $insert('submission_files', [
            'submission_id' => $ids['submission'], 'storage_key' => "{$set}/work.pdf",
            'original_filename' => 'work.pdf', 'mime_type' => 'application/pdf', 'file_size' => 3,
        ]);
        $ids['grade'] = $insert('assignment_grades', ['submission_id' => $ids['submission'], 'score' => 8, 'graded_at' => $at]);

        $assessment = $insert('assessments', [
            'class_offering_id' => $this->offering->id, 'term_id' => $this->term->id, 'title' => "Quiz {$set}",
            'assessment_type' => 'quiz', 'delivery' => 'online', 'max_score' => 5, 'weight' => 10, 'status' => 'published',
        ]);
        $question = $insert('assessment_questions', ['assessment_id' => $assessment, 'question_type' => 'short_answer', 'question_text' => 'Why?', 'points' => 5]);
        $ids['attempt'] = $insert('assessment_attempts', [
            'assessment_id' => $assessment, 'student_id' => $this->student->id, 'started_at' => $at,
            'submitted_at' => $at, 'status' => 'graded', 'total_score' => 4,
        ]);
        $ids['answer'] = $insert('assessment_answers', ['attempt_id' => $ids['attempt'], 'question_id' => $question, 'answer_json' => '"Because"', 'score_awarded' => 4]);

        DB::table('notifications')->insert([
            'id' => $ids['notification'] = (string) Str::uuid(), 'type' => 'test', 'notifiable_type' => 'user',
            'notifiable_id' => $this->studentUser->id, 'school_id' => $this->school->id, 'data' => '{}',
            'created_at' => $at, 'updated_at' => $at,
        ]);
        $announcement = $insert('announcements', ['title' => "News {$set}", 'body' => 'Hello', 'audience_type' => 'all', 'status' => 'published', 'published_at' => $at]);
        $ids['read'] = DB::table('announcement_reads')->insertGetId([
            'school_id' => $this->school->id, 'announcement_id' => $announcement, 'user_id' => $this->studentUser->id, 'read_at' => $at,
        ]);
        $ids['meeting'] = $insert('meeting_slots', [
            'teacher_membership_id' => $this->membershipOf($this->studentUser, $this->school)->id,
            'starts_at' => $at, 'ends_at' => $at->copy()->addMinutes(15), 'student_id' => $this->student->id, 'parent_note' => 'About reading',
        ]);
        $ids['audit'] = DB::table('audit_logs')->insertGetId([
            'school_id' => $this->school->id, 'action' => 'updated', 'entity_type' => 'student', 'created_at' => $at,
        ]);

        $this->{$set} = $ids;
    }

    public function test_report_only_changes_nothing(): void
    {
        $this->artisan('nataye:retention')
            ->expectsOutputToContain('Nothing was deleted')
            ->assertSuccessful();

        $this->assertDatabaseHas('attendance_sessions', ['id' => $this->old['session']]);
        $this->assertDatabaseHas('submission_files', ['id' => $this->old['file']]);
        $this->assertDatabaseHas('assessment_answers', ['id' => $this->old['answer']]);
        $this->assertDatabaseHas('notifications', ['id' => $this->old['notification']]);
        $this->assertDatabaseHas('announcement_reads', ['id' => $this->old['read']]);
        $this->assertDatabaseHas('audit_logs', ['id' => $this->old['audit']]);
        Storage::disk(SubmissionFile::DISK)->assertExists('old/work.pdf');
    }

    public function test_apply_removes_only_records_past_their_period_and_keeps_marks(): void
    {
        $this->artisan('nataye:retention --apply')->assertSuccessful();

        // Past their period: gone.
        $this->assertDatabaseMissing('attendance_sessions', ['id' => $this->old['session']]);
        $this->assertDatabaseMissing('attendance_records', ['id' => $this->old['record']]);
        $this->assertDatabaseMissing('submission_files', ['id' => $this->old['file']]);
        Storage::disk(SubmissionFile::DISK)->assertMissing('old/work.pdf');
        $this->assertDatabaseHas('assignment_submissions', ['id' => $this->old['submission'], 'text_response' => null]);
        $this->assertDatabaseMissing('assessment_answers', ['id' => $this->old['answer']]);
        $this->assertDatabaseMissing('notifications', ['id' => $this->old['notification']]);
        $this->assertDatabaseMissing('announcement_reads', ['id' => $this->old['read']]);
        $this->assertDatabaseMissing('meeting_slots', ['id' => $this->old['meeting']]);
        $this->assertDatabaseMissing('audit_logs', ['id' => $this->old['audit']]);

        // The official record stays: grade, attempt and its mark.
        $this->assertDatabaseHas('assignment_grades', ['id' => $this->old['grade']]);
        $this->assertDatabaseHas('assessment_attempts', ['id' => $this->old['attempt'], 'total_score' => 4]);

        // Recent records are untouched.
        $this->assertDatabaseHas('attendance_sessions', ['id' => $this->recent['session']]);
        $this->assertDatabaseHas('submission_files', ['id' => $this->recent['file']]);
        Storage::disk(SubmissionFile::DISK)->assertExists('recent/work.pdf');
        $this->assertDatabaseHas('assignment_submissions', ['id' => $this->recent['submission'], 'text_response' => 'My recent answer']);
        $this->assertDatabaseHas('assessment_answers', ['id' => $this->recent['answer']]);
        $this->assertDatabaseHas('notifications', ['id' => $this->recent['notification']]);
        $this->assertDatabaseHas('announcement_reads', ['id' => $this->recent['read']]);
        $this->assertDatabaseHas('meeting_slots', ['id' => $this->recent['meeting']]);
        $this->assertDatabaseHas('audit_logs', ['id' => $this->recent['audit']]);
    }
}
