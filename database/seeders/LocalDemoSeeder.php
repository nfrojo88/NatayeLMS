<?php

namespace Database\Seeders;

use App\Domains\Academics\Actions\ApplyStructureTemplate;
use App\Domains\Academics\Actions\CreateTerm;
use App\Domains\Academics\Actions\SaveClassOffering;
use App\Domains\Academics\Actions\SetCurrentAcademicYear;
use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Academics\Models\Grade;
use App\Domains\Academics\Models\Section;
use App\Domains\Academics\Models\Subject;
use App\Domains\Academics\Models\Term;
use App\Domains\Academy\Academy;
use App\Domains\Academy\Certificates;
use App\Domains\Academy\Enums\Audience;
use App\Domains\Academy\Enums\ExamLevel;
use App\Domains\Academy\Enums\SetKind;
use App\Domains\Academy\Models\AcademyCourse;
use App\Domains\Academy\Models\AcademyExamDate;
use App\Domains\Academy\Models\AcademyLessonProgress;
use App\Domains\Academy\Models\AcademyPlan;
use App\Domains\Academy\Models\AcademyQuestionSet;
use App\Domains\Academy\Models\AcademySubscriptionRequest;
use App\Domains\Academy\Practice;
use App\Domains\Academy\StudyPlan;
use App\Domains\Access\Models\Role;
use App\Domains\Access\SystemRoles;
use App\Domains\Activities\Models\Club;
use App\Domains\Activities\Models\ClubMember;
use App\Domains\Activities\Models\ClubNotice;
use App\Domains\Admissions\ApplicationStatus;
use App\Domains\Admissions\Models\AdmissionApplication;
use App\Domains\Assessments\Actions\RecordMarks;
use App\Domains\Assessments\Actions\SaveAssessment;
use App\Domains\Assessments\Actions\SaveQuestion;
use App\Domains\Assessments\Enums\AssessmentStatus;
use App\Domains\Assessments\Enums\AssessmentType;
use App\Domains\Assessments\Models\Assessment;
use App\Domains\Assessments\Models\QuestionBankItem;
use App\Domains\Assessments\QuestionBank;
use App\Domains\Assignments\Actions\SaveAssignment;
use App\Domains\Assignments\Enums\AssignmentStatus;
use App\Domains\Assignments\Models\Assignment;
use App\Domains\Assignments\Models\AssignmentSubmission;
use App\Domains\Attendance\Actions\RecordAttendance;
use App\Domains\Attendance\Enums\AbsenceReason;
use App\Domains\Attendance\Models\AbsenceNote;
use App\Domains\Calendar\Enums\EventAudience;
use App\Domains\Calendar\Enums\EventCategory;
use App\Domains\Calendar\Models\SchoolEvent;
use App\Domains\Communication\Actions\AnnouncementReads;
use App\Domains\Communication\Enums\AnnouncementAudience;
use App\Domains\Communication\Enums\AnnouncementStatus;
use App\Domains\Communication\Models\Announcement;
use App\Domains\Communication\Models\ConsentRequest;
use App\Domains\Communication\Models\ConsentResponse;
use App\Domains\Communication\Models\Conversation;
use App\Domains\Communication\Models\ConversationParticipant;
use App\Domains\Facilities\Models\Room;
use App\Domains\Facilities\Models\RoomBooking;
use App\Domains\Fees\Fees;
use App\Domains\Fees\Models\FeeCharge;
use App\Domains\Fees\Models\FeePayment;
use App\Domains\Grading\Actions\ApplyGradingTemplate;
use App\Domains\Grading\Actions\CalculateResults;
use App\Domains\Grading\Models\ReportCardComment;
use App\Domains\Grading\Models\YearEndDecision;
use App\Domains\Learning\Actions\CreateCourseForOffering;
use App\Domains\Learning\Actions\RecordLessonProgress;
use App\Domains\Learning\Enums\CourseStatus;
use App\Domains\Learning\Enums\LiveLessonMode;
use App\Domains\Learning\LessonCheck;
use App\Domains\Learning\Models\ClassDiaryEntry;
use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\LiveLesson;
use App\Domains\Library\Models\LibraryBook;
use App\Domains\Library\Models\LibraryLoan;
use App\Domains\Meetings\MeetingBooking;
use App\Domains\Meetings\Models\MeetingSlot;
use App\Domains\ParentPortal\WeeklySummary;
use App\Domains\People\Actions\AdmitStudent;
use App\Domains\People\Models\BehaviourNote;
use App\Domains\People\Models\EarlyDeparture;
use App\Domains\People\Models\Guardian;
use App\Domains\People\Models\PickupContact;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentHealth;
use App\Domains\StaffAttendance\Models\StaffAttendanceRecord;
use App\Domains\StaffAttendance\StaffAttendance;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Enums\SchoolStatus;
use App\Domains\Tenancy\Models\School;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Timetable\Actions\AddTimetableEntry;
use App\Domains\Timetable\Cover;
use App\Domains\Timetable\Enums\StaffAbsenceReason;
use App\Domains\Timetable\Models\CoverAssignment;
use App\Domains\Timetable\Models\LeaveRequest;
use App\Domains\Timetable\Models\StaffAbsence;
use App\Domains\Transport\Models\BusNotice;
use App\Domains\Transport\Models\BusRider;
use App\Domains\Transport\Models\BusRoute;
use App\Domains\Video\Enums\VideoProvider;
use App\Domains\Video\Enums\VideoStatus;
use App\Domains\Video\Enums\VideoVisibility;
use App\Domains\Video\Models\Video;
use App\Domains\Visitors\Enums\VisitPurpose;
use App\Domains\Visitors\Models\Visitor;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Local development accounts. All passwords are "password".
 */
class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'platform@nataye.test'], [
            'name' => 'Platform Admin',
            'password' => 'password',
            'email_verified_at' => now(),
        ])->forceFill(['is_platform_admin' => true])->save();

        $school = School::firstOrCreate(['code' => 'DEMO'], [
            'name' => 'Nataye Demo School',
            'slug' => 'nataye-demo-school',
            'timezone' => 'Africa/Addis_Ababa',
            'status' => SchoolStatus::Active,
            'settings_json' => ['report_card_rank' => true] + School::DEFAULT_SETTINGS,
        ]);

        $this->member($school, 'admin@nataye.test', 'Demo School Admin', SystemRoles::SCHOOL_ADMIN);
        $this->member($school, 'registrar@nataye.test', 'Demo Registrar', SystemRoles::REGISTRAR);
        $accountant = $this->member($school, 'accountant@nataye.test', 'Demo Accountant', SystemRoles::ACCOUNTANT);
        $teacher = $this->member($school, 'teacher@nataye.test', 'Demo Teacher', SystemRoles::TEACHER);
        // A second teacher with no classes of their own, free to cover (Phase 35).
        $coverTeacher = $this->member($school, 'teacher2@nataye.test', 'Second Teacher', SystemRoles::TEACHER);

        $admin = User::where('email', 'admin@nataye.test')->firstOrFail();

        app(CurrentSchool::class)->run($school, function () use ($school, $teacher, $admin, $coverTeacher, $accountant) {
            $this->academics($school, $teacher);
            $this->classroom($school, $teacher, $admin);
            $this->assessment($school);
            $this->progressReport($school);
            $this->questionBank($school, $teacher);
            $this->messaging($school, $teacher);
            $this->calendar($school);
            $this->absenceNotes($school);
            $this->liveLessons($school, $teacher);
            $this->meetings($school, $teacher);
            $this->diary($school, $teacher);
            $this->reportComments($school, $teacher);
            $this->behaviourNotes($school, $teacher);
            $this->cover($school, $teacher, $coverTeacher);
            $this->health();
            $this->pickup($school);
            $this->library($school);
            $this->clubs($teacher, $coverTeacher);
            $this->transport();
            $this->fees($school, $accountant);
            $this->applications($school);
            $this->staffAttendance($school);
            $this->leave($school, $coverTeacher);
            $this->visitors($teacher);
            $this->rooms($school, $teacher, $coverTeacher);
            $this->academy($school, $admin);
            $this->permissionSlip($school, $teacher);
            $this->yearEnd($school, $admin);
            $this->comingTests($school);

            // This week's summary for the families (Decision #123).
            app(WeeklySummary::class)->send($school, WeeklySummary::weekStart($school->today()));
        });
    }

    /**
     * Messaging switched on, with one conversation between the teacher and
     * Abel's parent.
     */
    private function messaging(School $school, SchoolMembership $teacher): void
    {
        if (Conversation::exists()) {
            return;
        }

        $school->update(['settings_json' => array_merge($school->settings_json ?? [], ['messaging_enabled' => true])]);

        $abel = Student::where('admission_number', '2026-001')->firstOrFail();
        $parent = User::where('email', 'parent@nataye.test')->firstOrFail();

        // Written directly, so the demo sends no notifications or email.
        $conversation = Conversation::create(['student_id' => $abel->id, 'created_by_user_id' => $teacher->user_id]);
        $conversation->participants()->createMany([
            ['user_id' => $teacher->user_id, 'role' => ConversationParticipant::STAFF, 'last_read_at' => now()],
            ['user_id' => $parent->id, 'role' => ConversationParticipant::GUARDIAN, 'last_read_at' => now()->subHour()],
        ]);
        $conversation->messages()->create(['sender_user_id' => $teacher->user_id, 'body' => 'Hello, Abel counted to 20 on his own today. Well done to him!', 'created_at' => now()->subHours(2)]);
        $conversation->messages()->create(['sender_user_id' => $parent->id, 'body' => 'Thank you, teacher. We practise at home every evening.']);
        $conversation->update(['last_message_at' => now()]);
    }

    /**
     * An online live lesson tomorrow morning for the teacher's first class.
     */
    private function liveLessons(School $school, SchoolMembership $teacher): void
    {
        if (LiveLesson::exists()) {
            return;
        }

        $offering = ClassOffering::where('teacher_membership_id', $teacher->id)->orderBy('id')->firstOrFail();
        $start = $school->parseLocal($school->today()->addDay()->toDateString().' 10:00');

        LiveLesson::create([
            'class_offering_id' => $offering->id,
            'title' => 'Revision before the test',
            'mode' => LiveLessonMode::Online,
            'meeting_url' => 'https://meet.example.com/nataye-demo',
            'notes' => 'Bring your exercise book.',
            'starts_at' => $start,
            'ends_at' => $start->addMinutes(40),
            'created_by_membership_id' => $teacher->id,
        ]);
    }

    /**
     * Class diary entries for Mathematics on the last school days.
     */
    private function diary(School $school, SchoolMembership $teacher): void
    {
        if (ClassDiaryEntry::exists()) {
            return;
        }

        $math = ClassOffering::where('teacher_membership_id', $teacher->id)
            ->whereHas('subject', fn ($q) => $q->where('code', 'MATH'))->firstOrFail();
        $year = $math->academicYear;
        $entries = [
            ['Counting to 20 with bottle tops', 'Most students counted to 20 without help.', 'Count 20 things at home and draw them.'],
            ['Counting to 10 again', null, null],
            ['Numbers 1 to 10: writing them', 'We practised writing 6 and 9.', 'Write the numbers 1 to 10 three times.'],
        ];

        $day = $school->today();
        foreach ($entries as [$topic, $notes, $homework]) {
            while ($day->isWeekend()) {
                $day = $day->subDay();
            }
            if ($day->lt($year->start_date)) {
                break;
            }
            ClassDiaryEntry::create([
                'class_offering_id' => $math->id, 'entry_date' => $day->toDateString(), 'topic' => $topic,
                'notes' => $notes, 'homework' => $homework, 'written_by_membership_id' => $teacher->id,
            ]);
            $day = $day->subDay();
        }
    }

    /**
     * Paper tests in the next two weeks, two of them on the same day, so the
     * test schedule and the same-day warning have something to show.
     */
    private function comingTests(School $school): void
    {
        if (Assessment::where('title', 'Shapes test')->exists()) {
            return;
        }

        $today = $school->today();
        $term = Term::where('start_date', '<=', $today)->where('end_date', '>=', $today)->first() ?? Term::orderBy('start_date')->firstOrFail();
        $day = $today->addWeek()->startOfWeek()->addDay(); // Tuesday next week
        $tests = [
            ['MATH', 'Shapes test', 'test', $day->setTime(9, 0)],
            ['ENG', 'Spelling test', 'test', $day->setTime(11, 0)],
            ['AMH', 'Reading exam', 'exam', $day->addDays(3)->setTime(9, 0)],
        ];

        foreach ($tests as [$code, $title, $type, $at]) {
            $offering = ClassOffering::whereHas('subject', fn ($q) => $q->where('code', $code))->first();
            if ($offering === null) {
                continue;
            }
            $assessment = app(SaveAssessment::class)->handle($offering, [
                'title' => $title, 'term_id' => $term->id, 'assessment_type' => $type, 'delivery' => 'paper',
                'max_score' => 20, 'weight' => 20, 'scheduled_at' => $school->parseLocal($at->format('Y-m-d H:i')),
            ]);
            $assessment->update(['status' => AssessmentStatus::Scheduled]);
        }
    }

    /**
     * One example year-end decision, so the page and the promotion screen
     * show what a decision looks like.
     */
    private function yearEnd(School $school, User $admin): void
    {
        if (YearEndDecision::exists()) {
            return;
        }

        $section = Section::where('name', 'A')->whereHas('academicYear', fn ($q) => $q->where('is_current', true))->firstOrFail();
        $student = $section->activeEnrollments()->with('student')->get()->pluck('student')->sortBy('admission_number')->first();

        YearEndDecision::create([
            'student_id' => $student->id, 'academic_year_id' => $section->academic_year_id, 'section_id' => $section->id,
            'outcome' => 'promoted', 'note' => 'Example decision for the demo.',
            'decided_by_membership_id' => SchoolMembership::where('user_id', $admin->id)->value('id'),
        ]);
    }

    /**
     * The homeroom teacher's conduct grades and comments for two students
     * of section A this term.
     */
    private function reportComments(School $school, SchoolMembership $teacher): void
    {
        if (ReportCardComment::exists()) {
            return;
        }

        $section = Section::where('homeroom_membership_id', $teacher->id)->firstOrFail();
        $today = $school->today()->toDateString();
        $terms = Term::where('academic_year_id', $section->academic_year_id)->orderBy('start_date')->get();
        $term = $terms->first(fn (Term $t) => $t->start_date->toDateString() <= $today && $t->end_date->toDateString() >= $today) ?? $terms->first();
        $students = $section->activeEnrollments()->with('student')->get()->pluck('student')->sortBy('admission_number')->values();
        $comments = [
            ['A', 'Abel is kind to classmates and always ready to help. Reading a little every evening would help with spelling.'],
            ['B', 'Hana works hard in class but has missed several days this term. Please make sure Hana comes to school every day.'],
        ];

        foreach ($students->take(count($comments)) as $i => $student) {
            ReportCardComment::create([
                'student_id' => $student->id, 'term_id' => $term->id, 'conduct' => $comments[$i][0],
                'comment' => $comments[$i][1], 'written_by_membership_id' => $teacher->id,
            ]);
        }
    }

    /**
     * Behaviour notes from the teacher: praise shared with Abel's family, a
     * staff-only concern, and a shared concern about Hana (Decision #101).
     */
    private function behaviourNotes(School $school, SchoolMembership $teacher): void
    {
        if (BehaviourNote::exists()) {
            return;
        }

        $offering = ClassOffering::where('teacher_membership_id', $teacher->id)->orderBy('id')->firstOrFail();
        $abel = Student::where('admission_number', '2026-001')->firstOrFail();
        $hana = Student::where('admission_number', '2026-002')->firstOrFail();
        $today = $school->today();

        foreach ([
            [$abel, 'praise', 'kindness', 3, 'Helped a classmate who was stuck on fractions, patiently and without giving the answer.', true],
            [$abel, 'concern', 'disruption', 6, 'Talked with a neighbour during the short test. Settled after one reminder.', false],
            [$hana, 'concern', 'homework', 1, 'Mathematics homework was not handed in on three days this week.', true],
            [$hana, 'praise', 'participation', 8, 'Explained a method on the board clearly to the whole class.', false],
        ] as [$student, $kind, $category, $daysAgo, $note, $shared]) {
            BehaviourNote::create([
                'student_id' => $student->id, 'academic_year_id' => $offering->academic_year_id, 'class_offering_id' => $offering->id,
                'kind' => $kind, 'category' => $category, 'noted_on' => $today->subDays($daysAgo)->toDateString(),
                'note' => $note, 'shared_with_family' => $shared, 'written_by_membership_id' => $teacher->id,
            ]);
        }
    }

    /**
     * The demo teacher is away today (or next Monday at the weekend); the
     * second teacher covers the first two periods, the rest still need cover
     * (Decision #102).
     */
    private function cover(School $school, SchoolMembership $teacher, SchoolMembership $coverTeacher): void
    {
        if (StaffAbsence::exists()) {
            return;
        }

        $day = $school->today()->isoWeekday() >= 6 ? $school->today()->next(CarbonImmutable::MONDAY) : $school->today();
        $absence = StaffAbsence::create([
            'membership_id' => $teacher->id, 'starts_on' => $day->toDateString(), 'ends_on' => $day->toDateString(),
            'reason' => 'training', 'note' => 'Lesson plans are on the staffroom desk.',
        ]);

        foreach (app(Cover::class)->missedPeriods($absence)->take(2) as $period) {
            CoverAssignment::create([
                'staff_absence_id' => $absence->id, 'class_timetable_id' => $period['entry']->id,
                'cover_date' => $period['date']->toDateString(), 'cover_membership_id' => $coverTeacher->id,
            ]);
        }
    }

    /**
     * Abel's parent has told the school about a peanut allergy (Decision #103).
     */
    private function health(): void
    {
        if (StudentHealth::exists()) {
            return;
        }

        StudentHealth::create([
            'student_id' => Student::where('admission_number', '2026-001')->firstOrFail()->id,
            'allergies' => 'Peanuts: severe. Abel carries an adrenaline pen in the front pocket of the school bag.',
            'medications' => 'None taken at school.',
            'emergency_plan' => 'Use the pen at once, call an ambulance, then call the parent on +251 911 000 001.',
            'blood_group' => 'O+',
            'updated_by_user_id' => User::where('email', 'parent@nataye.test')->value('id'),
        ]);
    }

    /**
     * Abel's aunt may collect them, and did so yesterday for a dentist
     * appointment (Decision #105).
     */
    private function pickup(School $school): void
    {
        if (PickupContact::exists()) {
            return;
        }

        $abel = Student::where('admission_number', '2026-001')->firstOrFail();
        PickupContact::create([
            'student_id' => $abel->id,
            'full_name' => 'Almaz Bekele',
            'relationship' => 'Aunt',
            'phone' => '+251 911 222 333',
            'note' => 'Collects on Fridays.',
            'added_by_user_id' => User::where('email', 'parent@nataye.test')->value('id'),
        ]);

        EarlyDeparture::create([
            'student_id' => $abel->id,
            'left_at' => $school->parseLocal($school->today()->subDay()->toDateString().' 11:15'),
            'collected_by' => 'Almaz Bekele',
            'on_pickup_list' => true,
            'reason' => 'Dentist appointment',
            'recorded_by_membership_id' => SchoolMembership::whereHas('user', fn ($q) => $q->where('email', 'registrar@nataye.test'))->value('id'),
        ]);
    }

    /**
     * A small library: Abel has a book due next week and Hana has one that
     * is overdue (Decision #106).
     */
    private function library(School $school): void
    {
        if (LibraryBook::exists()) {
            return;
        }

        $registrar = User::where('email', 'registrar@nataye.test')->value('id');
        $books = collect([
            ['Fikir Eske Mekabir', 'Haddis Alemayehu', 'Amharic novels', 'A1', 2],
            ['Oromay', 'Bealu Girma', 'Amharic novels', 'A1', 1],
            ['The Lion and the Jewel', 'Wole Soyinka', 'Plays', 'B3', 3],
            ['First Science Encyclopedia', null, 'Science', 'C2', 4],
            ['Grade 1 Mathematics Workbook', null, 'Mathematics', 'D1', 10],
            ['Ethiopian Folk Tales', null, 'Stories', 'E1', 5],
        ])->map(fn ($b) => LibraryBook::create([
            'title' => $b[0], 'author' => $b[1], 'category' => $b[2], 'shelf' => $b[3], 'copies' => $b[4], 'added_by_user_id' => $registrar,
        ]));

        $desk = SchoolMembership::whereHas('user', fn ($q) => $q->where('email', 'registrar@nataye.test'))->value('id');
        $today = $school->today();
        LibraryLoan::create([
            'library_book_id' => $books[5]->id, 'student_id' => Student::where('admission_number', '2026-001')->value('id'),
            'lent_on' => $today->subDays(5)->toDateString(), 'due_on' => $today->addDays(9)->toDateString(), 'lent_by_membership_id' => $desk,
        ]);
        LibraryLoan::create([
            'library_book_id' => $books[3]->id, 'student_id' => Student::where('admission_number', '2026-002')->value('id'),
            'lent_on' => $today->subDays(20)->toDateString(), 'due_on' => $today->subDays(6)->toDateString(), 'lent_by_membership_id' => $desk,
        ]);
    }

    /**
     * Three clubs: Abel is in the chess club, which has a notice from its
     * leader (Decision #107).
     */
    private function clubs(SchoolMembership $teacher, SchoolMembership $coverTeacher): void
    {
        if (Club::exists()) {
            return;
        }

        $chess = Club::create([
            'name' => 'Chess club',
            'description' => 'Learn the moves, play friendly games and get ready for the inter-school tournament in March.',
            'meets' => 'Wednesdays 15:30, Room 4',
            'leader_membership_id' => $teacher->id,
            'capacity' => 16,
        ]);
        Club::create([
            'name' => 'Football',
            'description' => 'Training for boys and girls of every level. Bring sports shoes and water.',
            'meets' => 'Tuesdays and Fridays 15:30, sports field',
            'leader_membership_id' => $coverTeacher->id,
            'capacity' => 22,
        ]);
        Club::create([
            'name' => 'Science club',
            'description' => 'Experiments and projects for the school science fair.',
            'meets' => 'Thursdays 15:30, Laboratory',
            'leader_membership_id' => $teacher->id,
            'open_to_join' => false,
        ]);

        foreach (['2026-001', '2026-003'] as $number) {
            ClubMember::create(['club_id' => $chess->id, 'student_id' => Student::where('admission_number', $number)->value('id')]);
        }
        ClubNotice::create([
            'club_id' => $chess->id,
            'body' => 'No meeting next Wednesday because of exams. We start again the week after.',
            'posted_by_membership_id' => $teacher->id,
            'created_at' => now()->subDay(),
        ]);
    }

    /**
     * Two bus routes; Abel and Hana ride Route 1 and there was a message
     * about a late bus this morning (Decision #108).
     */
    private function transport(): void
    {
        if (BusRoute::exists()) {
            return;
        }

        $bole = BusRoute::create([
            'name' => 'Route 1 · Bole', 'vehicle' => 'Blue bus · AA 3-12345', 'seats' => 30,
            'driver_name' => 'Getachew Alemu', 'driver_phone' => '+251 911 555 111',
            'assistant_name' => 'Meseret Haile', 'assistant_phone' => '+251 911 555 222',
        ]);
        $stops = collect([['Bole Medhanialem', '07:05', '16:10'], ['Edna Mall', '07:15', '16:00'], ['Atlas', '07:25', '15:50']])
            ->map(fn ($s, $i) => $bole->stops()->create(['name' => $s[0], 'position' => $i + 1, 'morning_time' => $s[1], 'afternoon_time' => $s[2]]));
        $cmc = BusRoute::create(['name' => 'Route 2 · CMC', 'vehicle' => 'White minibus · AA 2-67890', 'seats' => 14, 'driver_name' => 'Dawit Tadesse', 'driver_phone' => '+251 911 555 333']);
        $cmc->stops()->create(['name' => 'CMC Michael', 'position' => 1, 'morning_time' => '07:00', 'afternoon_time' => '16:15']);

        BusRider::create(['bus_route_id' => $bole->id, 'bus_stop_id' => $stops[1]->id, 'student_id' => Student::where('admission_number', '2026-001')->value('id')]);
        BusRider::create(['bus_route_id' => $bole->id, 'bus_stop_id' => $stops[0]->id, 'student_id' => Student::where('admission_number', '2026-002')->value('id')]);
        BusNotice::create(['bus_route_id' => $bole->id, 'body' => 'Heavy traffic near Bole: the bus is about 15 minutes late this morning.', 'created_at' => now()->subHours(3)]);
    }

    /**
     * Staff attendance for this month so far, with self check-in on
     * (Decision #120). Today is left for staff to check in.
     */
    private function staffAttendance(School $school): void
    {
        if (StaffAttendanceRecord::exists()) {
            return;
        }

        $school->update(['settings_json' => array_merge($school->settings_json ?? [], ['staff_check_in' => true, 'staff_start_time' => '08:00'])]);
        $attendance = app(StaffAttendance::class);
        $staff = $attendance->staff();
        $today = $school->today();
        foreach ($attendance->schoolDays($today->startOfMonth()) as $i => $day) {
            if ($day->isSameDay($today)) {
                continue;
            }
            foreach ($staff as $j => $m) {
                [$status, $arrived, $note] = match (true) {
                    $m->user->email === 'teacher@nataye.test' && $i % 4 === 1 => ['late', '08:'.str_pad((string) (10 + $i), 2, '0', STR_PAD_LEFT), 'Traffic'],
                    $m->user->email === 'teacher2@nataye.test' && $i === 2 => ['absent', null, 'Sick, called in'],
                    default => ['present', '07:'.(45 + ($j * 3) % 14), null],
                };
                StaffAttendanceRecord::create(['membership_id' => $m->id, 'date' => $day->toDateString(), 'status' => $status, 'arrived_at' => $arrived, 'note' => $note]);
            }
        }
    }

    /**
     * Online applications are open, with three families at different steps
     * (Decision #119).
     */
    private function applications(School $school): void
    {
        if (AdmissionApplication::exists()) {
            return;
        }

        $school->update(['settings_json' => array_merge($school->settings_json ?? [], [
            'applications_open' => true,
            'applications_intro' => "We have places in Grade 1 for next September.\nAfter you apply, the office calls you to book a short entrance interview.\nBring the birth certificate and the last report card to the interview.",
        ])]);
        $grade = Grade::orderBy('sequence')->orderBy('grade_number')->firstOrFail();
        $base = ['grade_id' => $grade->id, 'relationship' => 'Mother'];
        AdmissionApplication::create([
            'reference' => 'A7KQ2MX', 'child_first_name' => 'Hana', 'child_middle_name' => 'Tadesse', 'child_last_name' => 'Wolde',
            'date_of_birth' => now()->subYears(6)->subMonths(2)->toDateString(), 'gender' => 'Female', 'guardian_name' => 'Selam Kebede',
            'phone' => '+251 911 400 100', 'email' => 'selam@example.com', 'previous_school' => 'Little Stars Kindergarten',
            'notes' => 'Hana has a younger brother who may apply next year.', 'created_at' => now()->subDays(1),
        ] + $base);
        AdmissionApplication::create([
            'reference' => 'A3PW9RT', 'child_first_name' => 'Yonas', 'child_middle_name' => 'Getahun', 'child_last_name' => 'Ayele',
            'date_of_birth' => now()->subYears(6)->subMonths(7)->toDateString(), 'gender' => 'Male', 'guardian_name' => 'Getahun Ayele',
            'relationship' => 'Father', 'phone' => '0912 500 200', 'status' => ApplicationStatus::Interview,
            'interview_at' => $school->today()->addDays(3)->setTime(9, 30)->utc(), 'interview_note' => 'Bring the birth certificate.',
            'created_at' => now()->subDays(6),
        ] + $base);
        AdmissionApplication::create([
            'reference' => 'A5NC8LD', 'child_first_name' => 'Ruth', 'child_middle_name' => 'Daniel', 'child_last_name' => 'Mekonnen',
            'date_of_birth' => now()->subYears(6)->subMonths(4)->toDateString(), 'gender' => 'Female', 'guardian_name' => 'Daniel Mekonnen',
            'relationship' => 'Father', 'phone' => '0913 600 300', 'status' => ApplicationStatus::Accepted,
            'decision_note' => 'Welcome! Please complete the admission at the office before January 15.', 'decided_at' => now()->subDays(2),
            'staff_note' => 'Entrance interview went well. Reads simple words.', 'created_at' => now()->subDays(14),
            'decided_by_membership_id' => SchoolMembership::whereHas('user', fn ($q) => $q->where('email', 'registrar@nataye.test'))->value('id'),
        ] + $base);
    }

    /**
     * School fees (Decision #118): registration and the first term are
     * billed; Abel's family has paid part, another family all of it.
     */
    private function fees(School $school, SchoolMembership $accountant): void
    {
        if (FeeCharge::exists()) {
            return;
        }

        $fees = app(Fees::class);
        $year = $fees->currentYear() ?? throw new \RuntimeException('The demo needs a current academic year.');
        $today = $school->today();
        foreach ([['Registration', 500, -30], ['Tuition · Term 1', 4500, -10], ['Tuition · Term 2', 4500, 40]] as [$name, $amount, $days]) {
            $fees->charge(['academic_year_id' => $year->id, 'grade_id' => null, 'name' => $name, 'amount_birr' => $amount, 'due_on' => $today->addDays($days)->toDateString()]);
        }

        $abel = Student::where('admission_number', '2026-001')->firstOrFail();
        $fees->record($abel, ['amount_birr' => 500, 'method' => 'cash', 'reference' => null, 'paid_on' => $today->subDays(32)->toDateString(), 'note' => null]);
        $fees->record($abel, ['amount_birr' => 2000, 'method' => 'telebirr', 'reference' => 'TB8K2Q91XZ', 'paid_on' => $today->subDays(12)->toDateString(), 'note' => 'Part of term 1']);
        $other = Student::where('admission_number', '2026-002')->first();
        if ($other !== null) {
            $fees->record($other, ['amount_birr' => 5000, 'method' => 'bank', 'reference' => 'CBE-0042-7781', 'paid_on' => $today->toDateString(), 'note' => null]);
        }
        FeePayment::query()->update(['recorded_by_membership_id' => $accountant->id]);
        $school->update(['settings_json' => array_merge($school->settings_json ?? [], [
            'fees_instructions' => "Pay at the school office (Mon–Fri, 8:00–16:00), or:\nCommercial Bank of Ethiopia · Nataye Demo School · 1000 1234 5678\nTelebirr merchant 123456\nBring or send the transaction number so we can give you a receipt.",
        ])]);
    }

    /**
     * The second teacher has asked for two days of training leave next week
     * (Decision #109).
     */
    private function leave(School $school, SchoolMembership $coverTeacher): void
    {
        if (LeaveRequest::exists()) {
            return;
        }

        $monday = $school->today()->next(CarbonInterface::MONDAY);
        LeaveRequest::create([
            'membership_id' => $coverTeacher->id,
            'starts_on' => $monday->toDateString(),
            'ends_on' => $monday->addDay()->toDateString(),
            'reason' => StaffAbsenceReason::Training,
            'note' => 'Regional science teachers workshop. Worksheets for my classes are in the staff room.',
        ]);
    }

    /**
     * Today's visitors: an inspector still on site to see the teacher, and
     * a delivery that has left (Decision #110).
     */
    private function visitors(SchoolMembership $teacher): void
    {
        if (Visitor::exists()) {
            return;
        }

        $desk = SchoolMembership::whereHas('user', fn ($q) => $q->where('email', 'registrar@nataye.test'))->value('id');
        Visitor::create([
            'full_name' => 'Tesfaye Bekele', 'organisation' => 'Addis Ababa Education Bureau', 'phone' => '+251 911 777 888',
            'purpose' => VisitPurpose::Official, 'host_membership_id' => $teacher->id, 'badge' => 'V1', 'id_checked' => true,
            'signed_in_at' => now()->subMinutes(40), 'signed_in_by_membership_id' => $desk,
        ]);
        Visitor::create([
            'full_name' => 'Samuel Getahun', 'organisation' => 'Shola Stationery', 'purpose' => VisitPurpose::Delivery,
            'visiting' => 'Store room', 'badge' => 'V2', 'id_checked' => true, 'note' => 'Exercise books for Grade 1.',
            'signed_in_at' => now()->subHours(2), 'signed_out_at' => now()->subHours(2)->addMinutes(20),
            'signed_in_by_membership_id' => $desk, 'signed_out_by_membership_id' => $desk,
        ]);
    }

    /**
     * Nataye Academy (Decision #112): plans, published courses for the three
     * national exams, Abel with a code-based subscription, a batch of
     * codes, and the school admin's request for a school subscription.
     */
    private function academy(School $school, User $admin): void
    {
        if (AcademyPlan::exists()) {
            return;
        }
        $nataye = User::where('email', 'platform@nataye.test')->firstOrFail();

        $term = AcademyPlan::create(['name' => 'Student · 3 months', 'audience' => Audience::Student, 'months' => 3, 'price_birr' => 450, 'description' => 'One student, every course and practice question.']);
        AcademyPlan::create(['name' => 'Student · 1 year', 'audience' => Audience::Student, 'months' => 12, 'price_birr' => 1200, 'description' => 'Best value for exam year.']);
        $schoolPlan = AcademyPlan::create(['name' => 'School · 1 year', 'audience' => Audience::School, 'months' => 12, 'price_birr' => 25000, 'description' => 'Every student and teacher in the school.']);

        $courses = [
            ['Grade 12 Mathematics: national exam revision', ExamLevel::Grade12, 'Mathematics', false, [
                ['How the national maths exam works', "## The exam\n\nThe Grade 12 mathematics paper has **65 multiple-choice questions**. Each has four choices and one right answer.\n\n- Read every choice before you answer.\n- Leave hard questions and come back.\n- There is no penalty for a wrong answer, so answer every question.", true],
                ['Functions and their graphs', "## Key ideas\n\n- A function gives exactly one output for each input.\n- The **domain** is every allowed input; the **range** is every output.\n- For f(x) = ax² + bx + c the vertex is at x = −b / 2a.", false],
                ['Exponents and logarithms', "## Rules to remember\n\n- log(ab) = log a + log b\n- log(a/b) = log a − log b\n- log(aⁿ) = n log a\n\nPractise changing between 2³ = 8 and log₂ 8 = 3.", false],
                ['Sequences and series', "## Arithmetic and geometric\n\n- Arithmetic: aₙ = a₁ + (n − 1)d\n- Geometric: aₙ = a₁ · rⁿ⁻¹\n- Sum of a geometric series: Sₙ = a₁(1 − rⁿ) / (1 − r)", false],
            ]],
            ['Grade 12 Biology: cells and genetics', ExamLevel::Grade12, 'Biology', false, [
                ['The cell and its parts', 'Learn the job of the nucleus, mitochondria, ribosomes and the cell membrane.', true],
                ['Cell division: mitosis and meiosis', 'Mitosis makes two identical cells; meiosis makes four sex cells with half the chromosomes.', false],
                ['Mendel and inheritance', 'Dominant and recessive alleles, Punnett squares and the 3 : 1 ratio.', false],
            ]],
            ['Grade 8 General Science: revision', ExamLevel::Grade8, 'General Science', true, [
                ['Matter and its properties', 'Solids, liquids and gases, and how they change state.', false],
                ['Energy and its forms', 'Kinetic, potential, heat, light and electrical energy, and how energy changes form.', false],
            ]],
            ['Grade 6 English: reading and grammar', ExamLevel::Grade6, 'English', false, [
                ['Reading for the main idea', 'Read the whole passage once, then ask: what is it mostly about?', true],
                ['Tenses: past, present and future', 'I walk (present), I walked (past), I will walk (future).', false],
            ]],
        ];
        foreach ($courses as [$title, $level, $subject, $free, $lessons]) {
            $course = AcademyCourse::create(['title' => $title, 'exam_level' => $level, 'subject' => $subject, 'is_free' => $free, 'is_published' => true,
                'description' => "Short lessons that follow the Ethiopian {$level->shortLabel()} curriculum, with notes to revise from.", 'created_by_user_id' => $nataye->id]);
            foreach ($lessons as $i => [$lessonTitle, $body, $sample]) {
                $course->lessons()->create(['title' => $lessonTitle, 'body' => $body, 'sequence' => $i + 1, 'is_free' => $sample]);
            }
        }
        AcademyCourse::create(['title' => 'Grade 12 Physics: mechanics', 'exam_level' => ExamLevel::Grade12, 'subject' => 'Physics', 'created_by_user_id' => $nataye->id]);

        // Abel used a code from a card; he has finished the first maths lesson.
        $academy = app(Academy::class);
        $codes = $academy->generateCodes($term, 10, 'Demo cards', null, $nataye);
        $abel = User::where('email', 'student@nataye.test')->firstOrFail();
        $academy->redeem($codes->first()->code, $abel, $abel);
        $first = AcademyCourse::where('subject', 'Mathematics')->firstOrFail()->lessons()->first();
        AcademyLessonProgress::create(['academy_lesson_id' => $first->id, 'user_id' => $abel->id, 'completed_at' => now()]);

        $this->practice($nataye, $abel);

        // Phase 49: demo exam dates (Nataye replaces them with the announced ones) and Abel's study plan.
        AcademyExamDate::create(['exam_level' => ExamLevel::Grade12, 'exam_on' => CarbonImmutable::now(Academy::TIMEZONE)->addMonths(6)->toDateString(), 'label' => 'Demo date']);
        AcademyExamDate::create(['exam_level' => ExamLevel::Grade8, 'exam_on' => CarbonImmutable::now(Academy::TIMEZONE)->addMonths(5)->toDateString(), 'label' => 'Demo date']);
        app(StudyPlan::class)->save($abel, ExamLevel::Grade12, 5);

        // Phase 50: Abel finished the free Grade 8 science revision course last month.
        $science = AcademyCourse::where('subject', 'General Science')->firstOrFail();
        foreach ($science->lessons()->get() as $lesson) {
            AcademyLessonProgress::create(['academy_lesson_id' => $lesson->id, 'user_id' => $abel->id, 'completed_at' => now()->subMonth()]);
        }
        app(Certificates::class)->issueIfComplete($abel, $science, $school)?->update(['issued_at' => now()->subMonth()]);

        AcademySubscriptionRequest::create([
            'audience' => Audience::School, 'school_id' => $school->id, 'requested_by_user_id' => $admin->id, 'academy_plan_id' => $schoolPlan->id,
            'phone' => '+251 911 222 333', 'payment_reference' => 'TB8K2QX91', 'note' => 'Paid by Telebirr for all our students.',
        ]);
    }

    /**
     * Exam practice (Decision #113): topic sets, a timed mock exam and a demo
     * paper in past-paper format, entered the way Nataye pastes them. Abel
     * has practised logarithms and sat the mock exam.
     */
    private function practice(User $nataye, User $abel): void
    {
        $sets = [
            [SetKind::Topic, ExamLevel::Grade12, 'Mathematics', 'Logarithms', 'Unit 3 · Logarithms', null, null, true, <<<'TXT'
1. log₂ 8 equals
A. 2
B. 3
C. 4
D. 8
Answer: B
Explanation: 2³ = 8, so log₂ 8 = 3.

2. log 100 (base 10) equals
A. 1
B. 10
C. 2
D. 100
Answer: C
Explanation: 10² = 100.

3. log a + log b equals
A. log (a + b)
B. log (ab)
C. log (a − b)
D. (log a)(log b)
Answer: B
Explanation: The product rule: log(ab) = log a + log b.

4. If log₃ x = 2, then x is
A. 6
B. 8
C. 9
D. 5
Answer: C
Explanation: x = 3² = 9.

5. log (aⁿ) equals
A. n log a
B. a log n
C. log a + n
D. (log a)ⁿ
Answer: A
Explanation: The power rule brings the exponent to the front.
TXT],
            [SetKind::Mock, ExamLevel::Grade12, 'Mathematics', 'Grade 12 Mathematics mock exam 1', null, null, 30, false, <<<'TXT'
1. The vertex of y = x² − 4x + 1 is at x =
A. −4
B. −2
C. 2
D. 4
Answer: C
Explanation: x = −b / 2a = 4 / 2 = 2.

2. The 10th term of 3, 7, 11, 15, … is
A. 39
B. 40
C. 43
D. 37
Answer: A
Explanation: aₙ = 3 + (n − 1)4, so a₁₀ = 3 + 36 = 39.

3. The domain of f(x) = √(x − 2) is
A. x > 2
B. x ≥ 2
C. x ≤ 2
D. all real numbers
Answer: B
Explanation: The number under the square root cannot be negative.

4. 2⁵ ÷ 2² equals
A. 2³
B. 2⁷
C. 2¹⁰
D. 1
Answer: A
Explanation: Subtract the exponents when dividing.

5. The sum 1 + 2 + 4 + 8 + 16 equals
A. 30
B. 31
C. 32
D. 16
Answer: B

6. If f(x) = 3x − 1, then f(4) is
A. 11
B. 12
C. 13
D. 7
Answer: A
Explanation: 3 × 4 − 1 = 11.
TXT],
            [SetKind::PastPaper, ExamLevel::Grade12, 'Mathematics', 'Demo past paper: Mathematics', null, '2015 E.C.', 20, false, <<<'TXT'
1. Which of these is a rational number?
A. √2
B. π
C. 0.75
D. √3
Answer: C
Explanation: 0.75 = 3/4.

2. The solution of 2x + 5 = 11 is
A. 2
B. 3
C. 8
D. 6
Answer: B

3. The slope of the line through (0, 1) and (2, 5) is
A. 1
B. 2
C. 3
D. 4
Answer: B
Explanation: (5 − 1) / (2 − 0) = 2.
TXT],
            [SetKind::Topic, ExamLevel::Grade8, 'General Science', 'States of matter', 'Unit 1 · Matter', null, null, true, <<<'TXT'
1. Water changing from liquid to gas is called
A. melting
B. freezing
C. evaporation
D. condensation
Answer: C

2. Which state of matter has a fixed shape?
A. solid
B. liquid
C. gas
Answer: A
Explanation: The particles of a solid are held in place.
TXT],
            [SetKind::Topic, ExamLevel::Grade6, 'English', 'Past tense', 'Grammar · Tenses', null, null, false, <<<'TXT'
1. Yesterday I ___ to the market.
A. go
B. went
C. going
D. goes
Answer: B
Explanation: “Yesterday” tells us to use the past tense.

2. She ___ her homework last night.
A. finish
B. finishes
C. finished
Answer: C
TXT],
        ];
        $practice = app(Practice::class);
        foreach ($sets as [$kind, $level, $subject, $title, $unit, $year, $minutes, $free, $questions]) {
            $set = AcademyQuestionSet::create([
                'kind' => $kind, 'exam_level' => $level, 'subject' => $subject, 'title' => $title, 'unit' => $unit, 'year' => $year,
                'duration_minutes' => $minutes, 'is_free' => $free, 'is_published' => true, 'created_by_user_id' => $nataye->id,
                'instructions' => $kind === SetKind::PastPaper ? 'Demo questions in the national exam format. Nataye uploads the real past papers.' : null,
            ]);
            $practice->import($set, $questions);
        }

        $logs = AcademyQuestionSet::where('title', 'Logarithms')->firstOrFail();
        $attempt = $practice->start($logs, $abel);
        foreach ($logs->questions()->get() as $i => $question) {
            $practice->answer($attempt, $question, $i === 3 ? 0 : $question->correct_option);
        }

        // Phase 47: Abel also sat the mock exam (3 of 6), and two teachers
        // tried the free logarithms set, so the overview has numbers.
        $mock = AcademyQuestionSet::where('kind', SetKind::Mock)->firstOrFail();
        $attempt = $practice->start($mock, $abel);
        $practice->submit($attempt, $mock->questions()->get()->mapWithKeys(fn ($q, $i) => [$q->id => $i % 2 === 0 ? $q->correct_option : ($q->correct_option + 1) % count($q->options)])->all());
        foreach (['teacher@nataye.test', 'teacher2@nataye.test'] as $email) {
            $teacher = User::where('email', $email)->firstOrFail();
            $attempt = $practice->start($logs, $teacher);
            foreach ($logs->questions()->get() as $i => $question) {
                $practice->answer($attempt, $question, $i === 3 ? 1 : $question->correct_option);
            }
        }
    }

    /**
     * Shared rooms, including classroom 101 that the timetable already uses,
     * and two bookings on the next school day (Decision #111).
     */
    private function rooms(School $school, SchoolMembership $teacher, SchoolMembership $coverTeacher): void
    {
        if (Room::exists()) {
            return;
        }

        $lab = Room::create(['name' => 'Science lab', 'capacity' => 30, 'description' => 'Benches, sinks, microscopes and a projector.']);
        $hall = Room::create(['name' => 'Main hall', 'capacity' => 300, 'description' => 'Stage, sound system and chairs.']);
        Room::create(['name' => 'Computer room', 'capacity' => 25, 'description' => '25 computers and a printer.']);
        Room::create(['name' => '101', 'capacity' => 40, 'description' => 'Grade 1 A classroom.']);

        $day = $school->today()->addDay();
        while ($day->isWeekend()) {
            $day = $day->addDay();
        }
        $section = Section::where('homeroom_membership_id', $teacher->id)->firstOrFail();
        RoomBooking::create([
            'room_id' => $lab->id, 'membership_id' => $teacher->id, 'section_id' => $section->id, 'booked_on' => $day->toDateString(),
            'starts_at' => '11:15', 'ends_at' => '12:00', 'purpose' => 'Plant growth experiment',
        ]);
        RoomBooking::create([
            'room_id' => $hall->id, 'membership_id' => $coverTeacher->id, 'booked_on' => $day->toDateString(),
            'starts_at' => '14:00', 'ends_at' => '15:30', 'purpose' => 'Drama club rehearsal',
        ]);
    }

    /**
     * A museum trip for Grade 1 A next week; Hana's parent has not answered
     * yet (Decision #104).
     */
    private function permissionSlip(School $school, SchoolMembership $teacher): void
    {
        if (ConsentRequest::exists()) {
            return;
        }

        $section = Section::where('homeroom_membership_id', $teacher->id)->firstOrFail();
        $consent = ConsentRequest::create([
            'academic_year_id' => $section->academic_year_id,
            'title' => 'Visit to the National Museum',
            'details' => "We walk to the museum at 9:00 and are back by 12:30.\nBring water and a snack. There is no cost.",
            'event_date' => $school->today()->addWeek()->toDateString(),
            'respond_by' => $school->today()->addDays(4)->toDateString(),
            'created_by_membership_id' => $teacher->id,
        ]);
        $consent->sections()->sync([$section->id]);

        foreach ([['2026-003', true, null], ['2026-004', false, 'Yonas has a family event that day.']] as [$number, $agreed, $note]) {
            ConsentResponse::create([
                'consent_request_id' => $consent->id,
                'student_id' => Student::where('admission_number', $number)->firstOrFail()->id,
                'agreed' => $agreed, 'note' => $note,
            ]);
        }
    }

    /**
     * Parent meeting times the teacher offers next week, one booked by
     * Abel's parent.
     */
    private function meetings(School $school, SchoolMembership $teacher): void
    {
        if (MeetingSlot::exists()) {
            return;
        }

        $day = $school->today()->addWeek()->startOfWeek()->addDays(2);
        app(MeetingBooking::class)->offer($teacher, $day->toDateString(), '14:00', '15:30', 15, 'Room 101');

        $abel = Student::where('admission_number', '2026-001')->firstOrFail();
        $parent = User::where('email', 'parent@nataye.test')->firstOrFail();
        $slot = MeetingSlot::orderBy('starts_at')->skip(1)->firstOrFail();
        $slot->update(['student_id' => $abel->id, 'booked_by_user_id' => $parent->id, 'booked_at' => now(), 'parent_note' => 'How is Abel doing with reading?']);
    }

    /**
     * A waiting absence note from Abel's parent for tomorrow.
     */
    private function absenceNotes(School $school): void
    {
        if (AbsenceNote::exists()) {
            return;
        }

        $abel = Student::where('admission_number', '2026-001')->firstOrFail();
        $parent = User::where('email', 'parent@nataye.test')->firstOrFail();
        $tomorrow = $school->today()->addDay()->toDateString();

        AbsenceNote::create([
            'student_id' => $abel->id,
            'guardian_id' => Guardian::where('user_id', $parent->id)->value('id'),
            'submitted_by_user_id' => $parent->id,
            'starts_on' => $tomorrow,
            'ends_on' => $tomorrow,
            'reason' => AbsenceReason::Medical,
            'details' => 'Dentist appointment in the morning.',
        ]);
    }

    /**
     * Holidays, an exam week and meetings in the coming weeks.
     */
    private function calendar(School $school): void
    {
        if (SchoolEvent::exists()) {
            return;
        }

        $today = $school->today();
        $next = fn (int $month, int $day) => ($d = $today->setDate($today->year, $month, $day))->lte($today) ? $d->addYear() : $d;

        $events = [
            ['Ethiopian Christmas (Genna)', EventCategory::Holiday, $next(1, 7), null, EventAudience::Everyone],
            ['Epiphany (Timket)', EventCategory::Holiday, $next(1, 19), $next(1, 20), EventAudience::Everyone],
            ['Parent–teacher meeting', EventCategory::Event, $today->addDays(8), null, EventAudience::Everyone],
            ['Mid-term exams', EventCategory::Exams, $today->addDays(14), $today->addDays(18), EventAudience::Everyone],
            ['Staff meeting', EventCategory::Meeting, $today->addDays(3), null, EventAudience::Staff],
        ];

        foreach ($events as [$title, $category, $start, $end, $audience]) {
            SchoolEvent::create([
                'title' => $title, 'category' => $category, 'audience' => $audience,
                'starts_on' => $start->toDateString(), 'ends_on' => ($end ?? $start)->toDateString(),
            ]);
        }
    }

    /**
     * A student and a parent account, a published course with lessons,
     * yesterday's attendance and an announcement.
     */
    private function classroom(School $school, SchoolMembership $teacher, User $admin): void
    {
        if (Course::exists()) {
            return;
        }

        $abel = Student::where('admission_number', '2026-001')->firstOrFail();
        $studentMembership = $this->member($school, 'student@nataye.test', $abel->fullName(), SystemRoles::STUDENT);
        $abel->update(['user_id' => $studentMembership->user_id]);

        $parentMembership = $this->member($school, 'parent@nataye.test', 'Parent of Abel', SystemRoles::PARENT);
        $link = $abel->guardianLinks()->firstOrFail();
        $link->guardian->update(['email' => 'parent@nataye.test', 'user_id' => $parentMembership->user_id]);
        $link->update(['verified_at' => now()]);

        $math = ClassOffering::whereHas('subject', fn ($q) => $q->where('code', 'MATH'))->firstOrFail();
        $course = app(CreateCourseForOffering::class)->handle($math)->course;
        $course->update(['status' => CourseStatus::Published, 'description' => 'Numbers, counting and simple sums for Grade 1.']);

        $unit = $course->modules()->create(['title' => 'Unit 1: Numbers to 20', 'sequence' => 1, 'is_published' => true]);
        $lessons = [
            ['Counting to 10', "# Counting to 10\n\nCount the objects around you: **pencils**, books and chairs.\n\n- Say each number out loud\n- Point to each object once"],
            ['Counting to 20', "# Counting to 20\n\nAfter 10 come **11, 12, 13** … all the way to 20.\n\nPractise by counting your classmates."],
            ['Adding small numbers', "# Adding\n\nIf you have 2 mangoes and get 3 more, you have **5 mangoes**.\n\n2 + 3 = 5"],
        ];
        foreach ($lessons as $i => [$title, $body]) {
            $unit->lessons()->create([
                'title' => $title, 'content_type' => 'text', 'content_body' => $body, 'sequence' => $i + 1,
                'estimated_minutes' => 20, 'is_published' => true, 'published_at' => now(),
            ]);
        }
        // EduTube: a short demo clip in the school library, used by a video lesson.
        $video = Video::create([
            'title' => 'Counting with pictures (demo clip)',
            'description' => 'A 12-second demo video. Replace it with your own lessons.',
            'video_provider' => VideoProvider::Upload,
            'storage_key' => Storage::disk(Video::DISK)->putFileAs("schools/{$school->id}/videos", database_path('seeders/files/demo-counting.mp4'), 'demo-counting.mp4'),
            'original_filename' => 'demo-counting.mp4',
            'mime_type' => 'video/mp4',
            'file_size' => filesize(database_path('seeders/files/demo-counting.mp4')),
            'duration_seconds' => 12,
            'language_code' => 'en',
            'visibility' => VideoVisibility::School,
            'status' => VideoStatus::Published,
            'published_at' => now(),
            'created_by_user_id' => $teacher->user_id,
        ]);
        $video->metadata()->create(['subject_id' => $math->subject_id, 'grade_id' => $math->section->grade_id, 'topic' => 'Counting']);
        $unit->lessons()->create([
            'title' => 'Watch: counting with pictures', 'content_type' => 'video', 'video_id' => $video->id,
            'content_body' => 'Watch the clip, then count five things on your desk.', 'sequence' => count($lessons) + 1,
            'estimated_minutes' => 5, 'is_published' => true, 'published_at' => now(),
        ]);

        // Checks at the end of lessons (Decision #121).
        $published = $unit->lessons()->orderBy('sequence')->get();
        $checks = app(LessonCheck::class);
        $checks->addQuestion($published[0], ['question_text' => 'How many legs does a chair usually have?', 'options' => ['3', '4', '5'], 'correct' => '1', 'explanation' => 'Count each leg once: 1, 2, 3, 4.']);
        $checks->addQuestion($published[0], ['question_text' => 'Which number comes after 7?', 'options' => ['6', '8', '9'], 'correct' => '1', 'explanation' => 'Counting up: 6, 7, 8. The number after 7 is 8.']);
        $checks->addQuestion($published[0], ['question_text' => 'When you count objects, you point to each one…', 'options' => ['once', 'twice', 'never'], 'correct' => '0', 'explanation' => 'Point to each object once so you do not count it twice.']);
        $checks->addQuestion($published[2], ['question_text' => '2 + 3 = ?', 'options' => ['4', '5', '6'], 'correct' => '1', 'explanation' => 'Start at 2 and count on 3 more: 3, 4, 5.']);
        $checks->addQuestion($published[2], ['question_text' => 'You have 4 mangoes and get 1 more. How many now?', 'options' => ['3', '5', '6'], 'correct' => '1', 'explanation' => '4 + 1 = 5.']);
        $lessonOne = $published[0]->questions()->get();
        foreach (['2026-004' => [1, 1, 0], '2026-001' => [1, 1, 0], '2026-003' => [0, 1, 1]] as $number => $choices) {
            $student = Student::where('admission_number', $number)->first();
            if ($student !== null) {
                $checks->take($published[0], $student, $lessonOne->pluck('id')->combine($choices)->all());
            }
        }

        // Some online lesson progress, so the teacher's progress page has something to show.
        $record = app(RecordLessonProgress::class);
        foreach (['2026-004' => 3, '2026-001' => 1, '2026-003' => 0] as $number => $finished) {
            $student = Student::where('admission_number', $number)->first();
            if ($student === null) {
                continue;
            }
            foreach ($published->take($finished) as $lesson) {
                $record->completed($lesson, $student);
            }
            $record->opened($published[$finished], $student);
        }

        $course->modules()->create(['title' => 'Unit 2: Shapes', 'sequence' => 2, 'is_published' => false])
            ->lessons()->create(['title' => 'Circles and squares', 'content_type' => 'text', 'content_body' => 'Draft lesson.', 'sequence' => 1]);

        // A weekday timetable for Grade 1 A: four periods a day, subjects rotating.
        $offerings = ClassOffering::where('section_id', $math->section_id)->orderBy('id')->get();
        $periods = [['08:00', '08:40'], ['08:45', '09:25'], ['09:30', '10:10'], ['10:30', '11:10']];
        foreach (range(1, 5) as $day) {
            foreach ($periods as $p => [$start, $end]) {
                app(AddTimetableEntry::class)->handle($offerings[($day + $p) % $offerings->count()], $day, $start, $end, '101');
            }
        }

        $yesterday = $school->today()->subDay();
        $year = $math->academicYear;

        if ($yesterday->betweenIncluded($year->start_date, $year->end_date)) {
            $marks = Enrollment::where('section_id', $math->section_id)->pluck('student_id')
                ->mapWithKeys(fn ($id, $i) => [$id => ['status' => $i === 1 ? 'absent' : 'present']])
                ->all();
            app(RecordAttendance::class)->handle($math, $yesterday, $marks, true);

            // Three more school days with the same student absent, so the
            // "Students to follow up" list has someone on it.
            $day = $yesterday;
            $added = 0;
            while ($added < 3 && $day->subDay()->gte($year->start_date)) {
                $day = $day->subDay();
                if ($day->isWeekend()) {
                    continue;
                }
                try {
                    app(RecordAttendance::class)->handle($math, $day, $marks, true);
                    $added++;
                } catch (ValidationException) {
                    // A holiday or a day the class does not meet.
                }
            }
        }

        $announcement = Announcement::create([
            'title' => 'Welcome to Nataye LMS',
            'body' => "Students can now find their lessons under \"My learning\".\nParents will see school announcements here.",
            'audience_type' => AnnouncementAudience::All,
            'created_by_user_id' => $admin->id,
        ]);
        $announcement->update(['status' => AnnouncementStatus::Published, 'published_at' => now()]);

        // The demo teacher has read it, so the admin sees read receipts.
        if ($teacher = User::where('email', 'teacher@nataye.test')->first()) {
            app(AnnouncementReads::class)->record($announcement, $teacher);
        }
    }

    /**
     * The school question bank (Decision #124): the Adding quiz kept in the
     * bank, more Grade 1 Maths questions by topic, and a draft quiz built
     * from the bank.
     */
    private function questionBank(School $school, SchoolMembership $teacher): void
    {
        if (QuestionBankItem::exists()) {
            return;
        }

        $bank = app(QuestionBank::class);
        $author = User::findOrFail($teacher->user_id);
        $math = ClassOffering::whereHas('subject', fn ($q) => $q->where('code', 'MATH'))->firstOrFail();

        $adding = Assessment::where('title', 'Adding quiz')->with('questions')->firstOrFail();
        foreach ($adding->questions as $question) {
            $bank->fromQuestion($question, $math, $author, 'Adding');
        }
        QuestionBankItem::where('topic', 'Adding')->update(['difficulty' => 'easy']);

        $base = ['subject_id' => $math->subject_id, 'grade_id' => $math->grade_id, 'points' => 1];
        $items = [
            ['Adding', 'medium', 'multiple_choice', '7 + 6 = ?', ['12', '13', '14'], '1', null, 'Make 10 first: 7 + 3 = 10, then 3 more is 13.'],
            ['Adding', 'hard', 'short_answer', 'Hana has 8 mangoes and gets 9 more. How many does she have?', null, null, '17|seventeen', '8 + 9 = 17.'],
            ['Subtraction', 'easy', 'multiple_choice', '9 − 4 = ?', ['5', '4', '6'], '0', null, 'Count back 4 from 9: 8, 7, 6, 5.'],
            ['Subtraction', 'easy', 'true_false', '10 − 10 = 0', null, 'true', null, 'Taking away everything leaves nothing.'],
            ['Subtraction', 'medium', 'multiple_choice', '15 − 7 = ?', ['8', '9', '7'], '0', null, '15 − 5 = 10, then 2 more back is 8.'],
            ['Subtraction', 'medium', 'short_answer', 'There are 12 birds. 5 fly away. How many are left?', null, null, '7|seven', '12 − 5 = 7.'],
            ['Subtraction', 'hard', 'multiple_choice', 'Which is the same as 14 − 6?', ['10 − 2', '9 − 3', '12 − 6'], '0', null, 'Both make 8.'],
            ['Counting', 'easy', 'multiple_choice', 'Which number comes between 16 and 18?', ['15', '17', '19'], '1', null, null],
            ['Counting', 'medium', 'true_false', 'Counting in twos: 2, 4, 6, 9.', null, 'false', null, 'After 6 comes 8 when counting in twos.'],
            ['Shapes', 'easy', 'multiple_choice', 'How many sides does a triangle have?', ['3', '4', '5'], '0', null, 'Tri means three.'],
            ['Shapes', 'medium', 'multiple_choice', 'Which shape has 4 equal sides?', ['Rectangle', 'Square', 'Circle'], '1', null, null],
        ];
        foreach ($items as [$topic, $difficulty, $type, $text, $options, $correct, $accepted, $why]) {
            $bank->save([...$base, 'topic' => $topic, 'difficulty' => $difficulty, 'question_type' => $type, 'question_text' => $text,
                'options' => $options, 'correct' => $correct, 'accepted' => $accepted, 'explanation' => $why], $author);
        }

        $term = Term::whereKey($adding->term_id)->firstOrFail();
        $draft = app(SaveAssessment::class)->handle($math, [
            'title' => 'Taking away quiz', 'term_id' => $term->id, 'assessment_type' => 'quiz', 'delivery' => 'online',
            'weight' => 10, 'scheduled_at' => now()->addWeeks(2)->setTime(9, 0), 'closes_at' => now()->addWeeks(3),
            'time_limit_minutes' => 10, 'shuffle_questions' => true, 'reveal_answers' => true,
        ]);
        $bank->draw($draft, $math, 4, 'Subtraction');
    }

    /**
     * A term of released marks in every subject, homework and registers, so
     * the progress report has a story to tell (Decision #122): Abel is
     * strong in Amharic, improving in English and slipping in
     * Environmental Science, with one piece of homework missing.
     */
    private function progressReport(School $school): void
    {
        if (Assessment::where('title', 'Reading check 1')->exists()) {
            return;
        }

        $today = $school->today();
        $offerings = ClassOffering::with(['subject', 'section', 'academicYear'])->get()->keyBy(fn (ClassOffering $o) => $o->subject->code);
        $math = $offerings['MATH'];
        $term = Term::where('academic_year_id', $math->academic_year_id)
            ->whereDate('start_date', '<=', $today->toDateString())->orderByDesc('start_date')->firstOrFail();
        $roster = Student::whereIn('id', RecordAttendance::roster($math))->get()->keyBy('admission_number');

        // Scores out of 20 for 2026-001 (Abel), -002, -003, -004 on three dates.
        $plan = [
            'MATH' => [['Numbers quiz', 'quiz', 15, [14, 12, 17, 9]], ['Place value test', 'test', 30, [16, 13, 18, 11]]],
            'ENG' => [['Reading check 1', 'quiz', 65, [12, 15, 11, 14]], ['Spelling test', 'test', 45, [15, 16, 12, 13]], ['Reading check 2', 'quiz', 20, [17, 15, 13, 12]]],
            'AMH' => [['Fidel writing', 'test', 70, [18, 14, 15, 12]], ['Dictation', 'quiz', 40, [17, 15, 13, 14]], ['Reading aloud', 'oral', 12, [19, 16, 14, 13]]],
            'ENVSC' => [['Plants and animals', 'test', 60, [12, 15, 16, 11]], ['Our village', 'project', 35, [10, 14, 15, 12]], ['Water quiz', 'quiz', 9, [8, 13, 16, 10]]],
        ];
        $types = collect(AssessmentType::cases())->map->value;
        foreach ($plan as $code => $items) {
            $offering = $offerings[$code] ?? null;
            if ($offering === null) {
                continue;
            }
            foreach ($items as [$title, $type, $daysAgo, $scores]) {
                $test = app(SaveAssessment::class)->handle($offering, [
                    'title' => $title, 'term_id' => $term->id, 'assessment_type' => $types->contains($type) ? $type : 'test',
                    'delivery' => 'paper', 'max_score' => 20, 'weight' => 20, 'scheduled_at' => now()->subDays($daysAgo),
                ]);
                $marks = [];
                foreach (['2026-001', '2026-002', '2026-003', '2026-004'] as $i => $number) {
                    if ($student = $roster->get($number)) {
                        $marks[$student->id] = ['score' => $scores[$i]];
                    }
                }
                app(RecordMarks::class)->handle($test, $marks);
                $test->update(['status' => AssessmentStatus::Published, 'published_at' => $test->scheduled_at->copy()->addDays(2)->min(now())]);
            }
        }
        Assessment::where('title', 'Numbers to 20 — test')->update(['status' => AssessmentStatus::Published, 'published_at' => now()->subDays(3)]);

        // Homework that is already due: Abel handed in two of three, one late.
        foreach ([['ENG', 'Write five sentences about your family', 20, ['2026-001' => false, '2026-002' => false, '2026-003' => true]],
            ['ENVSC', 'Draw three animals and where they live', 12, ['2026-002' => false, '2026-003' => false, '2026-004' => false]],
            ['AMH', 'Copy the first row of fidel', 6, ['2026-001' => true, '2026-002' => false, '2026-004' => false]]] as [$code, $title, $daysAgo, $handedIn]) {
            $offering = $offerings[$code] ?? null;
            if ($offering === null) {
                continue;
            }
            $homework = Assignment::create([
                'class_offering_id' => $offering->id, 'title' => $title, 'instructions' => $title.'.',
                'available_at' => now()->subDays($daysAgo + 7), 'due_at' => now()->subDays($daysAgo), 'max_score' => 10,
                'submission_type' => 'text', 'allow_late' => true, 'max_attempts' => 1,
                'status' => AssignmentStatus::Published, 'published_at' => now()->subDays($daysAgo + 7),
            ]);
            foreach ($handedIn as $number => $late) {
                if ($student = $roster->get($number)) {
                    AssignmentSubmission::create([
                        'assignment_id' => $homework->id, 'student_id' => $student->id, 'attempt_number' => 1,
                        'text_response' => 'Done.', 'submitted_at' => now()->subDays($daysAgo)->addHours($late ? 30 : -5),
                        'is_late' => $late, 'status' => 'submitted',
                    ]);
                }
            }
        }

        // Mathematics registers on school days since early November.
        $abel = $roster->get('2026-001');
        $day = $today->subDays(45);
        $n = 0;
        while ($day->lt($today->subDays(5))) {
            $day = $day->addDay();
            if ($day->isWeekend()) {
                continue;
            }
            $n++;
            $marks = $roster->mapWithKeys(fn (Student $st) => [$st->id => ['status' => match (true) {
                $st->id === $abel?->id && in_array($n, [6, 19], true) => 'absent',
                $st->id === $abel?->id && $n === 12 => 'late',
                $st->admission_number === '2026-004' && $n % 5 === 0 => 'absent',
                default => 'present',
            }]])->all();
            try {
                app(RecordAttendance::class)->handle($math, $day, $marks, true);
            } catch (ValidationException) {
                // A holiday, or a day already recorded.
            }
        }
    }

    /**
     * The A–F grading scale, a published assignment, a graded paper test,
     * an open online quiz and draft term results for Mathematics.
     */
    private function assessment(School $school): void
    {
        app(ApplyGradingTemplate::class)->handle($school);

        if (Assessment::exists()) {
            return;
        }

        $math = ClassOffering::whereHas('subject', fn ($q) => $q->where('code', 'MATH'))->with('courseSection')->firstOrFail();
        $today = $school->today();
        $terms = Term::where('academic_year_id', $math->academic_year_id)->orderBy('start_date')->get();
        $term = $terms->first(fn (Term $t) => $t->start_date <= $today && $t->end_date >= $today) ?? $terms->first();

        $assignment = app(SaveAssignment::class)->handle($math, [
            'title' => 'Count the objects at home',
            'instructions' => "Count 10 objects at home and write down what they are.\nYou can also upload a photo.",
            'available_at' => now()->subDay(),
            'due_at' => now()->addWeek(),
            'max_score' => 10,
            'submission_type' => 'text_and_file',
            'allow_late' => true,
            'max_attempts' => 2,
        ]);
        $assignment->update(['status' => AssignmentStatus::Published, 'published_at' => now()]);

        $test = app(SaveAssessment::class)->handle($math, [
            'title' => 'Numbers to 20 — test', 'term_id' => $term->id, 'assessment_type' => 'test', 'delivery' => 'paper',
            'max_score' => 20, 'weight' => 40, 'scheduled_at' => now()->subWeek(),
        ]);
        $students = RecordAttendance::roster($math)->values();
        app(RecordMarks::class)->handle($test, $students->mapWithKeys(fn ($id, $i) => [$id => ['score' => [18, 15, 12, 9][$i % 4]]])->all());
        $test->update(['status' => AssessmentStatus::Graded]);

        $quiz = app(SaveAssessment::class)->handle($math, [
            'title' => 'Adding quiz', 'term_id' => $term->id, 'assessment_type' => 'quiz', 'delivery' => 'online',
            'weight' => 20, 'scheduled_at' => now()->subHour(), 'closes_at' => now()->addWeeks(2),
            'time_limit_minutes' => 15, 'shuffle_questions' => true, 'reveal_answers' => true,
        ]);
        $questions = app(SaveQuestion::class);
        $questions->handle($quiz, ['question_type' => 'multiple_choice', 'question_text' => '2 + 3 = ?', 'points' => 2, 'options' => ['4', '5', '6'], 'correct' => '1', 'explanation' => 'Start at 2 and count on 3 more: 3, 4, 5.']);
        $questions->handle($quiz, ['question_type' => 'true_false', 'question_text' => '10 is bigger than 12.', 'points' => 1, 'correct' => 'false', 'explanation' => '12 comes after 10 when counting, so 12 is bigger.']);
        $questions->handle($quiz, ['question_type' => 'short_answer', 'question_text' => 'Write the number that comes after 19.', 'points' => 2, 'accepted' => '20|twenty']);
        $quiz->update(['status' => AssessmentStatus::Scheduled]);

        app(CalculateResults::class)->handle($math, $term);
    }

    /**
     * A current year with terms, subjects, two Grade 1 sections and a few students.
     */
    private function academics(School $school, SchoolMembership $teacher): void
    {
        if (AcademicYear::exists()) {
            return;
        }

        app(ApplyStructureTemplate::class)->handle($school);

        $year = AcademicYear::create(['name' => '2026/27', 'start_date' => '2026-09-01', 'end_date' => '2027-07-15']);
        app(SetCurrentAcademicYear::class)->handle($year);
        app(CreateTerm::class)->handle($year, 'Semester 1', Carbon::parse('2026-09-01'), Carbon::parse('2027-01-31'));
        app(CreateTerm::class)->handle($year, 'Semester 2', Carbon::parse('2027-02-01'), Carbon::parse('2027-07-15'));

        $subjects = collect([['Mathematics', 'MATH'], ['English', 'ENG'], ['Amharic', 'AMH'], ['Environmental Science', 'ENVSC']])
            ->map(fn ($s) => Subject::create(['name' => $s[0], 'code' => $s[1]]));

        $grade1 = Grade::where('grade_number', 1)->firstOrFail();
        $sectionA = Section::create(['academic_year_id' => $year->id, 'grade_id' => $grade1->id, 'name' => 'A', 'capacity' => 40, 'room' => '101', 'homeroom_membership_id' => $teacher->id]);
        Section::create(['academic_year_id' => $year->id, 'grade_id' => $grade1->id, 'name' => 'B', 'capacity' => 40, 'room' => '102']);

        $offerings = app(SaveClassOffering::class);
        $subjects->each(fn (Subject $subject) => $offerings->create($sectionA, $subject, null, $teacher));

        $admit = app(AdmitStudent::class);
        foreach ([['Abel', 'Tesfaye'], ['Hana', 'Girma'], ['Liya', 'Bekele'], ['Yonas', 'Alemu']] as $i => [$first, $last]) {
            $admit->handle(
                ['admission_number' => sprintf('2026-%03d', $i + 1), 'first_name' => $first, 'last_name' => $last],
                $sectionA,
                ['full_name' => "Parent of {$first}", 'relationship' => 'Parent', 'phone' => sprintf('+2519000000%02d', $i + 1), 'is_primary' => true],
            );
        }
    }

    private function member(School $school, string $email, string $name, string $roleCode): SchoolMembership
    {
        $user = User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'password' => 'password',
            'email_verified_at' => now(),
        ]);

        $membership = SchoolMembership::acrossSchools()->firstOrCreate(
            ['school_id' => $school->id, 'user_id' => $user->id],
            ['membership_status' => MembershipStatus::Active, 'joined_at' => now()],
        );

        $membership->roles()->syncWithoutDetaching(
            Role::whereNull('school_id')->where('code', $roleCode)->pluck('id'),
        );

        return $membership;
    }
}
