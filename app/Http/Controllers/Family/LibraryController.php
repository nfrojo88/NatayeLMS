<?php

namespace App\Http\Controllers\Family;

use App\Domains\Library\Library;
use App\Domains\Library\Models\LibraryLoan;
use App\Domains\ParentPortal\GuardianAccess;
use App\Domains\People\Models\Student;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Library books a child has borrowed (Decision #106). Every verified
 * guardian link sees them, as with attendance.
 */
class LibraryController extends Controller
{
    public function __invoke(Request $request, Student $student, GuardianAccess $access, Library $library): View
    {
        $access->link($request->user(), $student) ?? abort(404);

        return view('library.student', [
            'title' => __('Library books · :name', ['name' => $student->first_name]),
            'back' => [route('family.show', $student), $student->fullName()],
            'today' => $library->today(),
            'loans' => LibraryLoan::where('student_id', $student->id)->with('book')->orderByRaw('returned_on is not null')->latest('lent_on')->latest('id')->limit(30)->get(),
            'catalogue' => false,
        ]);
    }
}
