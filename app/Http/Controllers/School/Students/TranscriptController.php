<?php

namespace App\Http\Controllers\School\Students;

use App\Domains\Audit\AuditLogger;
use App\Domains\Grading\Transcript;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A printable transcript of a student's published results across all years
 * (Decision #97), for registrars and report-card staff. Each opening is
 * recorded in the audit log, as it is an official record.
 */
class TranscriptController extends Controller
{
    public function __invoke(Request $request, Student $student, Transcript $transcript, AuditLogger $audit, CurrentSchool $currentSchool): View
    {
        abort_unless($request->user()->can('students.manage') || $request->user()->can('report_cards.manage'), 403);

        $audit->record('exported', $student, null, ['export' => 'transcript']);

        return view('school.print.transcript', [
            'student' => $student,
            'years' => $transcript->for($student),
            'issued' => $currentSchool->require()->today(),
        ]);
    }
}
