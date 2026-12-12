<?php

namespace App\Domains\Assignments\Actions;

use App\Domains\Assignments\Enums\SubmissionStatus;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Assignments\Models\AssignmentSubmission;
use App\Domains\Assignments\Models\SubmissionFile;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * A student hands in an assignment. Each hand-in is a new attempt; earlier
 * attempts are kept. The submission time is recorded by the server.
 */
class SubmitAssignment
{
    public const EXTENSIONS = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'jpg', 'jpeg', 'png', 'mp3', 'mp4'];

    public const MAX_KILOBYTES = 10 * 1024;

    public const MAX_FILES = 5;

    public function __construct(private readonly CurrentSchool $currentSchool) {}

    /**
     * @param  list<UploadedFile>  $files
     */
    public function handle(Assignment $assignment, Student $student, ?string $text, array $files = []): AssignmentSubmission
    {
        if (! $assignment->isAvailable() || ! $assignment->isFor($student->id)) {
            throw ValidationException::withMessages(['text_response' => __('This assignment is not open for you.')]);
        }

        $late = $assignment->isPastDue();

        if ($late && ! $assignment->allow_late) {
            throw ValidationException::withMessages(['text_response' => __('The due date has passed and late work is not accepted.')]);
        }

        $text = trim((string) $text);
        $type = $assignment->submission_type;

        if (! $type->allowsText()) {
            $text = '';
        }
        if (! $type->allowsFiles()) {
            $files = [];
        }

        if ($text === '' && $files === []) {
            throw ValidationException::withMessages(['text_response' => $type->allowsFiles() && ! $type->allowsText()
                ? __('Attach at least one file.')
                : __('Write your answer or attach a file.')]);
        }

        $school = $this->currentSchool->require();
        $stored = [];

        try {
            return DB::transaction(function () use ($assignment, $student, $text, $files, $late, $school, &$stored) {
                $previous = AssignmentSubmission::where('assignment_id', $assignment->id)
                    ->where('student_id', $student->id)
                    ->lockForUpdate()
                    ->max('attempt_number');

                if ((int) $previous >= $assignment->max_attempts) {
                    throw ValidationException::withMessages(['text_response' => __('You have used all your attempts for this assignment.')]);
                }

                $submission = AssignmentSubmission::create([
                    'assignment_id' => $assignment->id,
                    'student_id' => $student->id,
                    'attempt_number' => (int) $previous + 1,
                    'text_response' => $text === '' ? null : $text,
                    'submitted_at' => now(),
                    'is_late' => $late,
                    'status' => $late ? SubmissionStatus::Late : SubmissionStatus::Submitted,
                ]);

                foreach ($files as $file) {
                    $path = Storage::disk(SubmissionFile::DISK)->putFile("schools/{$school->id}/submissions/{$assignment->id}", $file);
                    $stored[] = $path;
                    $submission->files()->create([
                        'storage_key' => $path,
                        'original_filename' => mb_substr($file->getClientOriginalName(), 0, 255),
                        'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                        'file_size' => $file->getSize(),
                    ]);
                }

                return $submission;
            });
        } catch (Throwable $e) {
            // Do not leave files behind for a submission that was not saved.
            foreach ($stored as $path) {
                Storage::disk(SubmissionFile::DISK)->delete($path);
            }

            throw $e;
        }
    }
}
