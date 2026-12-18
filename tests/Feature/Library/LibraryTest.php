<?php

namespace Tests\Feature\Library;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Library\Models\LibraryBook;
use App\Domains\Library\Models\LibraryLoan;
use App\Domains\People\Actions\LinkGuardian;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsAcademics;
use Tests\TestCase;

class LibraryTest extends TestCase
{
    use BuildsAcademics;

    private School $school;

    private AcademicYear $year;

    private User $registrar;

    private User $pupil;

    private Student $student;

    private User $parent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 08:00:00');
        $this->school = School::factory()->create(['timezone' => 'Africa/Addis_Ababa']);
        $this->registrar = $this->memberOf($this->school, SystemRoles::REGISTRAR);
        $this->year = $this->currentYear($this->school);
        $section = $this->section($this->school, $this->year);
        $this->pupil = User::factory()->create();
        $this->student = $this->enrolledStudent($this->school, $section, $this->pupil);

        $this->parent = User::factory()->create();
        $this->memberOf($this->school, SystemRoles::PARENT, $this->parent);
        app(CurrentSchool::class)->run($this->school, function () {
            $link = app(LinkGuardian::class)->handle($this->student, ['full_name' => 'Tigist Parent', 'relationship' => 'Mother', 'phone' => '+251911000009']);
            $link->guardian->update(['user_id' => $this->parent->id]);
            $link->update(['verified_at' => now(), 'can_view_academic' => false]);
        });
    }

    private function desk()
    {
        return $this->actingInSchool($this->registrar, $this->school);
    }

    private function addBook(array $data = []): LibraryBook
    {
        $this->desk()->post('/library/books', $data + ['title' => 'Fikir Eske Mekabir', 'author' => 'Haddis Alemayehu', 'category' => 'Novels', 'shelf' => 'B2', 'copies' => 1])
            ->assertRedirect();

        return LibraryBook::withoutGlobalScopes()->latest('id')->first();
    }

    private function lend(LibraryBook $book, ?Student $student = null, string $due = '2026-12-24')
    {
        return $this->desk()->post("/library/books/{$book->id}/lend", ['admission_number' => ($student ?? $this->student)->admission_number, 'due_on' => $due]);
    }

    public function test_lending_and_returning_a_book(): void
    {
        $this->assertSame(StudentStatus::Active, $this->student->status);
        $this->desk()->get('/library')->assertOk()->assertSee('No books yet');
        $book = $this->addBook();
        $this->desk()->get('/library')->assertSee('Fikir Eske Mekabir')->assertSee('1 of 1');
        $this->desk()->get('/library?q=haddis')->assertSee('Fikir Eske Mekabir');
        $this->desk()->get('/library?q=physics')->assertDontSee('Fikir Eske Mekabir');

        $this->lend($book)->assertSessionHas('status', "Lent to {$this->student->fullName()} until Dec 24.");
        $loan = LibraryLoan::withoutGlobalScopes()->sole();
        $this->assertSame('2026-12-10', $loan->lent_on->toDateString());

        // The only copy is out; the same student cannot borrow it twice.
        $other = $this->enrolledStudent($this->school, $this->section($this->school, $this->year, 2));
        $this->lend($book, $other)->assertSessionHasErrors('admission_number');
        $this->desk()->post("/library/books/{$book->id}/lend", ['admission_number' => 'NOPE', 'due_on' => '2026-12-24'])->assertSessionHasErrors('admission_number');
        $this->desk()->put("/library/books/{$book->id}", ['title' => 'Fikir Eske Mekabir', 'copies' => 0])->assertSessionHasErrors('copies');

        // The student and the family see it.
        $this->actingInSchool($this->pupil, $this->school)->get('/learn/library')->assertOk()->assertSee('Fikir Eske Mekabir')->assertSee('Due Thu, Dec 24')->assertSee('All on loan');
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}")->assertSee(route('family.library', $this->student), false);
        $this->actingInSchool($this->parent, $this->school)->get("/family/{$this->student->id}/library")->assertOk()->assertSee('Fikir Eske Mekabir');
        $stranger = $this->memberOf($this->school, SystemRoles::PARENT);
        $this->actingInSchool($stranger, $this->school)->get("/family/{$this->student->id}/library")->assertNotFound();

        // Removing a book that is out is refused.
        $this->desk()->delete("/library/books/{$book->id}")->assertSessionHasErrors('book');

        $this->desk()->post("/library/loans/{$loan->id}/return")->assertSessionHas('status', "Fikir Eske Mekabir is back from {$this->student->first_name}.");
        $this->assertSame('2026-12-10', $loan->fresh()->returned_on->toDateString());
        $this->desk()->post("/library/loans/{$loan->id}/return")->assertSessionHas('status', 'This book was already returned.');
        $this->lend($book, $other)->assertSessionHasNoErrors();

        // A book with a loan history is archived rather than deleted.
        $this->desk()->post('/library/loans/'.LibraryLoan::withoutGlobalScopes()->latest('id')->first()->id.'/return');
        $this->desk()->delete("/library/books/{$book->id}")->assertRedirect('/library');
        $this->assertNotNull($book->fresh()->archived_at);
        $this->desk()->get('/library')->assertDontSee('Fikir Eske Mekabir');
        $this->actingInSchool($this->pupil, $this->school)->get('/learn/library')->assertSee('Fikir Eske Mekabir')->assertSee('Returned Dec 10');
    }

    public function test_limits_and_due_dates(): void
    {
        $books = collect(range(1, 4))->map(fn ($i) => $this->addBook(['title' => "Book {$i}", 'copies' => 2]));
        $this->lend($books[0], null, '2026-12-10')->assertSessionHasErrors('due_on');
        $this->lend($books[0], null, '2027-06-01')->assertSessionHasErrors('due_on');
        foreach ($books->take(3) as $book) {
            $this->lend($book)->assertSessionHasNoErrors();
        }
        $this->lend($books[3])->assertSessionHasErrors(['admission_number' => "{$this->student->first_name} already has 3 books. One must come back first."]);

        $left = $this->enrolledStudent($this->school, $this->section($this->school, $this->year, 3));
        $left->update(['status' => StudentStatus::Withdrawn]);
        $this->lend($books[3], $left)->assertSessionHasErrors('admission_number');
    }

    public function test_overdue_reminders_once_a_day(): void
    {
        Notification::fake();
        $book = $this->addBook();
        $this->lend($book, null, '2026-12-12');
        $this->desk()->get('/library/loans?overdue=1')->assertSee('Nothing overdue');

        $this->travelTo('2026-12-15 08:00:00');
        $this->desk()->get('/library')->assertOk();
        $this->desk()->get('/library/loans?overdue=1')->assertSee('Fikir Eske Mekabir')->assertSee('3 days late');
        $this->desk()->post('/library/loans/remind')->assertSessionHas('status', 'Reminder sent for 1 overdue book.');
        Notification::assertSentTo($this->pupil, SchoolNotification::class, fn ($n) => $n->kind === SchoolNotification::KIND_LIBRARY
            && $n->body === 'Please bring back "Fikir Eske Mekabir". It was due on Dec 12.');
        Notification::assertSentTo($this->parent, SchoolNotification::class, fn ($n) => str_ends_with($n->title, 'Library book overdue'));

        $loan = LibraryLoan::withoutGlobalScopes()->sole();
        $this->desk()->post("/library/loans/{$loan->id}/remind")->assertSessionHas('status', 'No reminder sent: the book is not overdue, or a reminder went today.');
        $this->desk()->post('/library/loans/remind')->assertSessionHas('status', 'No reminders sent: every overdue student was reminded today.');

        $this->travelTo('2026-12-16 08:00:00');
        $this->desk()->post("/library/loans/{$loan->id}/remind")->assertSessionHas('status', 'Reminder sent to the student and family.');
    }

    public function test_only_library_staff_use_the_desk(): void
    {
        $teacher = $this->memberOf($this->school, SystemRoles::TEACHER);
        $this->actingInSchool($teacher, $this->school)->get('/library')->assertForbidden();
        $this->actingInSchool($this->pupil, $this->school)->post('/library/books', ['title' => 'x', 'copies' => 1])->assertForbidden();
        $this->actingInSchool($teacher, $this->school)->get('/learn/library')->assertForbidden();
        $admin = $this->memberOf($this->school, SystemRoles::SCHOOL_ADMIN);
        $this->actingInSchool($admin, $this->school)->get('/library')->assertOk();
    }
}
