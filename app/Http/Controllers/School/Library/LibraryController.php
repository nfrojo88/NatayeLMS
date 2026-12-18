<?php

namespace App\Http\Controllers\School\Library;

use App\Domains\Library\Library;
use App\Domains\Library\Models\LibraryBook;
use App\Domains\Library\Models\LibraryLoan;
use App\Domains\People\Models\Student;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The library desk: catalogue, lending and returns (Decision #106).
 */
class LibraryController extends Controller
{
    public function __construct(private readonly Library $library) {}

    public function index(Request $request): View
    {
        $q = (string) $request->query('q', '');

        return view('school.library.index', [
            'q' => $q,
            'books' => LibraryBook::onShelf()->withOnLoan()->search($q)->orderBy('title')->paginate(30)->withQueryString(),
            'counts' => [
                'titles' => LibraryBook::onShelf()->count(),
                'out' => LibraryLoan::out()->count(),
                'overdue' => LibraryLoan::overdueOn($this->library->today())->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $book = LibraryBook::create($this->validated($request) + ['added_by_user_id' => $request->user()->id]);

        return redirect()->route('school.library.books.show', $book)->with('status', __('Book added to the library.'));
    }

    public function show(LibraryBook $book): View
    {
        $book->loadCount(['loans as on_loan_count' => fn ($q) => $q->whereNull('returned_on')]);

        return view('school.library.book', [
            'book' => $book,
            'loans' => $book->loans()->with('student')->orderByRaw('returned_on is not null')->latest('lent_on')->latest('id')->limit(50)->get(),
            'today' => $this->library->today(),
            'defaultDue' => $this->library->defaultDueDate(),
        ]);
    }

    public function update(Request $request, LibraryBook $book): RedirectResponse
    {
        $data = $this->validated($request);
        $out = LibraryLoan::out()->where('library_book_id', $book->id)->count();
        if ($data['copies'] < $out) {
            throw ValidationException::withMessages(['copies' => __(':count copies are on loan now.', ['count' => $out])]);
        }
        $book->update($data);

        return back()->with('status', __('Book saved.'));
    }

    public function destroy(LibraryBook $book): RedirectResponse
    {
        if (LibraryLoan::out()->where('library_book_id', $book->id)->exists()) {
            return back()->withErrors(['book' => __('Copies of this book are on loan. Wait until they come back.')]);
        }
        // Books with a loan history are kept for the students' records.
        $book->loans()->exists() ? $book->update(['archived_at' => now()]) : $book->delete();

        return redirect()->route('school.library.index')->with('status', __('Book removed from the library.'));
    }

    public function lend(Request $request, LibraryBook $book): RedirectResponse
    {
        $data = $request->validate([
            'admission_number' => ['required', 'string', 'max:50'],
            'due_on' => ['required', 'date_format:Y-m-d'],
        ]);
        $student = Student::where('admission_number', trim($data['admission_number']))->first()
            ?? throw ValidationException::withMessages(['admission_number' => __('No student has this admission number.')]);

        $loan = $this->library->lend($book, $student, $data['due_on']);

        return back()->with('status', __('Lent to :name until :date.', ['name' => $student->fullName(), 'date' => $loan->due_on->translatedFormat('M j')]));
    }

    public function loans(Request $request): View
    {
        $today = $this->library->today();
        $overdue = $request->boolean('overdue');

        return view('school.library.loans', [
            'overdue' => $overdue,
            'today' => $today,
            'loans' => LibraryLoan::query()->when($overdue, fn ($q) => $q->overdueOn($today), fn ($q) => $q->out())
                ->with(['book', 'student.activeEnrollment.section.grade'])
                ->orderBy('due_on')->paginate(50)->withQueryString(),
            'overdueCount' => LibraryLoan::overdueOn($today)->count(),
        ]);
    }

    public function giveBack(LibraryLoan $loan): RedirectResponse
    {
        $loan->load('book', 'student');

        return back()->with('status', $this->library->giveBack($loan)
            ? __(':title is back from :name.', ['title' => $loan->book->title, 'name' => $loan->student->first_name])
            : __('This book was already returned.'));
    }

    public function remind(LibraryLoan $loan): RedirectResponse
    {
        return back()->with('status', $this->library->remind(collect([$loan])) > 0
            ? __('Reminder sent to the student and family.')
            : __('No reminder sent: the book is not overdue, or a reminder went today.'));
    }

    public function remindAll(): RedirectResponse
    {
        $count = $this->library->remind(LibraryLoan::overdueOn($this->library->today())->get());

        return back()->with('status', trans_choice('{0} No reminders sent: every overdue student was reminded today.|{1} Reminder sent for :count overdue book.|[2,*] Reminders sent for :count overdue books.', $count));
    }

    /**
     * @return array{title: string, author: ?string, isbn: ?string, category: ?string, shelf: ?string, copies: int}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'author' => ['nullable', 'string', 'max:150'],
            'isbn' => ['nullable', 'string', 'max:20', 'regex:/^[0-9Xx -]+$/'],
            'category' => ['nullable', 'string', 'max:60'],
            'shelf' => ['nullable', 'string', 'max:30'],
            'copies' => ['required', 'integer', 'min:1', 'max:500'],
        ]);
    }
}
