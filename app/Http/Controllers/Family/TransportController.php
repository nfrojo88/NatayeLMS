<?php

namespace App\Http\Controllers\Family;

use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\Student;
use App\Domains\Transport\Models\BusNotice;
use App\Domains\Transport\Models\BusRider;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The child's school bus: route, stop, times, driver and news (Decision #108).
 */
class TransportController extends Controller
{
    public function __invoke(Request $request, Student $student, GuardianAccess $access): View
    {
        $access->link($request->user(), $student) ?? abort(404);
        $rider = BusRider::where('student_id', $student->id)->with(['route', 'stop'])->first();

        return view('family.transport', [
            'student' => $student,
            'rider' => $rider,
            'notices' => $rider === null ? collect() : BusNotice::where('bus_route_id', $rider->bus_route_id)->latest()->limit(10)->get(),
        ]);
    }
}
