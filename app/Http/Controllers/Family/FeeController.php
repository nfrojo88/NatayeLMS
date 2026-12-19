<?php

namespace App\Http\Controllers\Family;

use App\Domains\Fees\Fees;
use App\Domains\Fees\Models\FeePayment;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use App\Http\Controllers\School\FeeController as SchoolFeeController;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A child's school fees: what is owed, what was paid, and receipts
 * (Decision #118). Every verified guardian sees them.
 */
class FeeController extends Controller
{
    public function __construct(private readonly GuardianAccess $access) {}

    public function show(Request $request, Student $student, Fees $fees, CurrentSchool $currentSchool): View
    {
        $this->access->link($request->user(), $student) ?? abort(404);

        return view('family.fees', [
            'student' => $student,
            'account' => $fees->account($student),
            'today' => $fees->today(),
            'instructions' => $currentSchool->require()->setting('fees_instructions'),
        ]);
    }

    public function receipt(Request $request, Student $student, FeePayment $payment, SchoolFeeController $school): View
    {
        $this->access->link($request->user(), $student) ?? abort(404);
        abort_unless($payment->student_id === $student->id && ! $payment->isVoid(), 404);

        return $school->receiptView($payment, route('family.fees', $student));
    }
}
