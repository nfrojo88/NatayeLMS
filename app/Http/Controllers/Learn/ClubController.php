<?php

namespace App\Http\Controllers\Learn;

use App\Domains\Access\SystemRoles;
use App\Domains\Activities\Clubs;
use App\Domains\Activities\Models\Club;
use App\Domains\Activities\Models\ClubMember;
use App\Domains\People\Models\Student;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Students see the school's clubs, join and leave them (Decision #107).
 */
class ClubController extends Controller
{
    public function __construct(
        private readonly Clubs $clubs,
        private readonly CurrentSchool $currentSchool,
    ) {}

    public function index(): View
    {
        $student = $this->student();
        $mine = $this->clubs->forStudent($student);

        return view('clubs.student', [
            'title' => __('Clubs'),
            'back' => null,
            'mine' => $mine,
            'others' => Club::running()->withCount('members')->with('leader.user')->whereNotIn('id', $mine->pluck('id'))->orderBy('name')->get(),
            'canJoinMore' => $mine->count() < Clubs::MAX_PER_STUDENT,
        ]);
    }

    public function join(Club $club): RedirectResponse
    {
        $this->clubs->join($club, $this->student(), false, 'club');

        return back()->with('status', __('You joined :club.', ['club' => $club->name]));
    }

    public function leave(Club $club): RedirectResponse
    {
        ClubMember::where('club_id', $club->id)->where('student_id', $this->student()->id)->delete();

        return back()->with('status', __('You left :club.', ['club' => $club->name]));
    }

    private function student(): Student
    {
        $membership = $this->currentSchool->membership();
        abort_unless($membership?->hasRole(SystemRoles::STUDENT), 403);

        return Student::where('user_id', $membership->user_id)->first() ?? abort(403, __('Your account is not linked to a student record.'));
    }
}
