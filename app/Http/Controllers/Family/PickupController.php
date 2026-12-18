<?php

namespace App\Http\Controllers\Family;

use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\EarlyDeparture;
use App\Domains\People\Models\PickupContact;
use App\Domains\People\Models\Student;
use App\Domains\People\Pickup;
use App\Http\Controllers\Controller;
use App\Http\Controllers\School\Students\PickupController as StaffPickupController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Guardians keep the list of people allowed to collect their child, and see
 * early departures (Decision #105). Any verified link may change the list.
 */
class PickupController extends Controller
{
    public function __construct(
        private readonly Pickup $pickup,
        private readonly GuardianAccess $access,
    ) {}

    public function show(Request $request, Student $student): View
    {
        $this->access->link($request->user(), $student) ?? abort(404);

        return view('school.pickup.show', [
            'student' => $student,
            'guardians' => $this->pickup->guardians($student),
            'contacts' => $this->pickup->contacts($student),
            'departures' => EarlyDeparture::where('student_id', $student->id)->latest('left_at')->limit(20)->get(),
            'canRecord' => false,
            'canManage' => true,
            'contactAction' => route('family.pickup.store', $student),
            'removeRoute' => fn (PickupContact $c) => route('family.pickup.destroy', [$student, $c]),
            'back' => [route('family.show', $student), $student->fullName()],
            'family' => true,
        ]);
    }

    public function store(Request $request, Student $student): RedirectResponse
    {
        $this->access->link($request->user(), $student) ?? abort(404);
        StaffPickupController::addContact($request, $student);

        return back()->with('status', __('Added to the pickup list.'));
    }

    public function destroy(Request $request, Student $student, PickupContact $contact): RedirectResponse
    {
        $this->access->link($request->user(), $student) ?? abort(404);
        abort_unless($contact->student_id === $student->id, 404);
        $contact->delete();

        return back()->with('status', __('Removed from the pickup list.'));
    }
}
