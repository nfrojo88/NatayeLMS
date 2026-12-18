<?php

namespace App\Http\Controllers\Learn;

use App\Domains\Access\SystemRoles;
use App\Domains\Library\Library;
use App\Domains\Library\Models\LibraryBook;
use App\Domains\Library\Models\LibraryLoan;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A student's library books and the catalogue (Decision #106).
 */
class LibraryController extends Controller
{
    public function __invoke(Request $request, CurrentSchool $currentSchool, Library $library): View
    {
        $membership = $currentSchool->membership();
        abort_unless($membership?->hasRole(SystemRoles::STUDENT), 403);
        $student = Student::where('user_id', $membership->user_id)->first() ?? abort(403, __('Your account is not linked to a student record.'));
        $q = (string) $request->query('q', '');

        return view('library.student', [
            'title' => __('Library'),
            'back' => null,
            'today' => $library->today(),
            'loans' => LibraryLoan::where('student_id', $student->id)->with('book')->orderByRaw('returned_on is not null')->latest('lent_on')->latest('id')->limit(30)->get(),
            'catalogue' => true,
            'q' => $q,
            'books' => LibraryBook::onShelf()->withOnLoan()->search($q)->orderBy('title')->paginate(20)->withQueryString(),
        ]);
    }
}
