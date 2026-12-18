<?php

namespace App\Http\Controllers\School;

use App\Domains\Activities\Clubs;
use App\Domains\Activities\Models\Club;
use App\Domains\Activities\Models\ClubMember;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use App\Http\Controllers\School\Academics\SectionController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Clubs and activities for staff: managers set them up, leaders run them
 * (Decision #107).
 */
class ClubController extends Controller
{
    public function __construct(
        private readonly Clubs $clubs,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function index(): View
    {
        abort_unless($this->clubs->available(), 403);
        $manages = $this->clubs->managesAll();

        return view('school.clubs.index', [
            'manages' => $manages,
            'clubs' => Club::running()->withCount('members')->with('leader.user')
                ->when(! $manages, fn ($q) => $q->where('leader_membership_id', $this->currentSchool->membership()->id))
                ->orderBy('name')->get(),
            'teachers' => $manages ? SectionController::teacherOptions() : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->clubs->managesAll(), 403);
        $club = Club::create($this->validated($request));

        return redirect()->route('school.clubs.show', $club)->with('status', __('Club created.'));
    }

    public function show(Club $club): View
    {
        abort_unless($this->clubs->canRun($club), 403);
        $club->loadCount('members')->load('leader.user');

        return view('school.clubs.show', [
            'club' => $club,
            'manages' => $this->clubs->managesAll(),
            'members' => $club->members()->with('student.activeEnrollment.section.grade')->get()->sortBy(fn (ClubMember $m) => $m->student->fullName())->values(),
            'notices' => $club->notices()->with('postedBy.user')->latest()->limit(20)->get(),
            'teachers' => $this->clubs->managesAll() ? SectionController::teacherOptions() : collect(),
        ]);
    }

    public function update(Request $request, Club $club): RedirectResponse
    {
        abort_unless($this->clubs->managesAll() && $club->archived_at === null, 403);
        $data = $this->validated($request);
        $members = $club->members()->count();
        if ($data['capacity'] !== null && $data['capacity'] < $members) {
            throw ValidationException::withMessages(['capacity' => __('The club has :count members already.', ['count' => $members])]);
        }
        $club->update($data);

        return back()->with('status', __('Club saved.'));
    }

    public function close(Club $club): RedirectResponse
    {
        abort_unless($this->clubs->managesAll(), 403);
        $club->update(['archived_at' => now()]);

        return redirect()->route('school.clubs.index')->with('status', __('Club closed. Its members can no longer see it.'));
    }

    public function addMember(Request $request, Club $club): RedirectResponse
    {
        abort_unless($this->clubs->canRun($club), 403);
        $data = $request->validate(['admission_number' => ['required', 'string', 'max:50']]);
        $student = Student::where('admission_number', trim($data['admission_number']))->first()
            ?? throw ValidationException::withMessages(['admission_number' => __('No student has this admission number.')]);

        $this->clubs->join($club, $student, true);

        return back()->with('status', __(':name joined :club.', ['name' => $student->fullName(), 'club' => $club->name]));
    }

    public function removeMember(Club $club, ClubMember $member): RedirectResponse
    {
        abort_unless($this->clubs->canRun($club), 403);
        abort_unless($member->club_id === $club->id, 404);
        $member->load('student');
        $member->delete();

        return back()->with('status', __(':name left :club.', ['name' => $member->student->fullName(), 'club' => $club->name]));
    }

    public function notice(Request $request, Club $club): RedirectResponse
    {
        abort_unless($this->clubs->canRun($club) && $club->archived_at === null, 403);
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        $this->clubs->postNotice($club, trim($data['body']));

        return back()->with('status', __('Notice sent to the members and their families.'));
    }

    public function print(Club $club): View
    {
        abort_unless($this->clubs->canRun($club), 403);

        return view('school.print.club', [
            'club' => $club->load('leader.user'),
            'members' => $club->members()->with('student.activeEnrollment.section.grade')->get()->sortBy(fn (ClubMember $m) => $m->student->fullName())->values(),
        ]);
    }

    /**
     * @return array{name: string, description: ?string, meets: ?string, leader_membership_id: ?int, capacity: ?int, open_to_join: bool}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'meets' => ['nullable', 'string', 'max:150'],
            'leader_membership_id' => ['nullable', 'integer'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'open_to_join' => ['nullable', 'boolean'],
        ]);
        $leader = isset($data['leader_membership_id']) ? (int) $data['leader_membership_id'] : null;
        if ($leader !== null && ! SectionController::teacherOptions()->contains('id', $leader)) {
            throw ValidationException::withMessages(['leader_membership_id' => __('Choose a member of staff with the Teacher role.')]);
        }

        return [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'meets' => $data['meets'] ?? null,
            'leader_membership_id' => $leader,
            'capacity' => isset($data['capacity']) ? (int) $data['capacity'] : null,
            'open_to_join' => $request->boolean('open_to_join'),
        ];
    }
}
