<?php

namespace App\Console\Commands;

use App\Domains\Assignments\Models\SubmissionFile;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Applies the retention periods in config/retention.php across every school
 * (Decision #73). Without --apply it only reports what is past its period.
 */
class ApplyRetention extends Command
{
    protected $signature = 'nataye:retention {--apply : Delete the records listed instead of only reporting them}';

    protected $description = 'Report (or, with --apply, remove) records that are past their retention period';

    private const CHUNK = 500;

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $now = Carbon::now();

        $rows = [];
        foreach ($this->rules($now) as [$label, $cutoff, $count, $remove]) {
            $found = $count();
            $removed = $apply && $found > 0 ? $remove() : 0;
            $rows[] = [$label, $cutoff->toDateString(), $found, $apply ? $removed : '-'];
        }

        $this->table(['Record', 'Older than', 'Found', 'Removed'], $rows);

        if (! $apply) {
            $this->line('Nothing was deleted. Run again with --apply to remove these records.');
        }

        return self::SUCCESS;
    }

    /**
     * @return list<array{0: string, 1: Carbon, 2: callable(): int, 3: callable(): int}>
     */
    private function rules(Carbon $now): array
    {
        $notifications = $now->copy()->subMonths((int) config('retention.notifications_months'));
        $audit = $now->copy()->subYears((int) config('retention.audit_log_years'));
        $attendance = $now->copy()->subYears((int) config('retention.attendance_years'))->startOfDay();
        $submissions = $now->copy()->subYears((int) config('retention.submission_content_years'));
        $answers = $now->copy()->subYears((int) config('retention.quiz_answer_years'));

        $notificationQuery = fn (): Builder => DB::table('notifications')->where('created_at', '<', $notifications);
        $readQuery = fn (): Builder => DB::table('announcement_reads')->where('read_at', '<', $notifications);
        $meetingQuery = fn (): Builder => DB::table('meeting_slots')->where('ends_at', '<', $notifications);
        $auditQuery = fn (): Builder => DB::table('audit_logs')->where('created_at', '<', $audit);
        $attendanceQuery = fn (): Builder => DB::table('attendance_sessions')->where('attendance_date', '<', $attendance->toDateString());
        $fileQuery = fn (): Builder => DB::table('submission_files')
            ->join('assignment_submissions', 'assignment_submissions.id', '=', 'submission_files.submission_id')
            ->where('assignment_submissions.submitted_at', '<', $submissions);
        $textQuery = fn (): Builder => DB::table('assignment_submissions')
            ->where('submitted_at', '<', $submissions)->whereNotNull('text_response');
        $answerQuery = fn (): Builder => DB::table('assessment_answers')
            ->join('assessment_attempts', 'assessment_attempts.id', '=', 'assessment_answers.attempt_id')
            ->where('assessment_attempts.started_at', '<', $answers);

        return [
            ['In-app notifications', $notifications, fn () => $notificationQuery()->count(), fn () => $this->deleteIds($notificationQuery(), 'notifications', 'id')],
            // Who opened which announcement (Decision #86): kept as long as notifications.
            ['Announcement read records', $notifications, fn () => $readQuery()->count(), fn () => $this->deleteIds($readQuery(), 'announcement_reads', 'id')],
            // Parent–teacher meeting times and bookings with their notes (Decision #90).
            ['Parent–teacher meetings', $notifications, fn () => $meetingQuery()->count(), fn () => $this->deleteIds($meetingQuery(), 'meeting_slots', 'id')],
            ['Audit log entries', $audit, fn () => $auditQuery()->count(), fn () => $this->deleteIds($auditQuery(), 'audit_logs', 'id')],
            // Deleting a register removes its records and their change log (cascade).
            ['Attendance registers', $attendance, fn () => $attendanceQuery()->count(), fn () => $this->deleteIds($attendanceQuery(), 'attendance_sessions', 'id')],
            ['Submission files', $submissions, fn () => $fileQuery()->count(), fn () => $this->deleteSubmissionFiles($fileQuery())],
            ['Written submission answers', $submissions, fn () => $textQuery()->count(), fn () => $this->clearTextResponses($textQuery())],
            ['Quiz answers', $answers, fn () => $answerQuery()->count(), fn () => $this->deleteIds($answerQuery(), 'assessment_answers', 'assessment_answers.id')],
        ];
    }

    private function deleteIds(Builder $query, string $table, string $idColumn): int
    {
        $removed = 0;
        do {
            $ids = (clone $query)->limit(self::CHUNK)->pluck($idColumn);
            if ($ids->isNotEmpty()) {
                $removed += DB::table($table)->whereIn('id', $ids)->delete();
            }
        } while ($ids->count() === self::CHUNK);

        return $removed;
    }

    private function deleteSubmissionFiles(Builder $query): int
    {
        $removed = 0;
        do {
            $files = (clone $query)->limit(self::CHUNK)
                ->get(['submission_files.id', 'submission_files.storage_key']);
            foreach ($files as $file) {
                // Remove the stored file first: a row without a file is harmless, a file without a row is not findable.
                Storage::disk(SubmissionFile::DISK)->delete($file->storage_key);
                $removed += DB::table('submission_files')->where('id', $file->id)->delete();
            }
        } while ($files->count() === self::CHUNK);

        return $removed;
    }

    private function clearTextResponses(Builder $query): int
    {
        $cleared = 0;
        do {
            $ids = (clone $query)->limit(self::CHUNK)->pluck('id');
            if ($ids->isNotEmpty()) {
                $cleared += DB::table('assignment_submissions')->whereIn('id', $ids)->update(['text_response' => null]);
            }
        } while ($ids->count() === self::CHUNK);

        return $cleared;
    }
}
