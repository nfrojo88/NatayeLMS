<?php

namespace App\Http\Controllers\School;

use App\Domains\Access\Actions\InviteMember;
use App\Domains\Access\Actions\SetMembershipStatus;
use App\Domains\Access\Actions\UpdateMemberRoles;
use App\Domains\Access\Models\Role;
use App\Domains\Access\SystemRoles;
use App\Domains\People\Models\StaffProfile;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Tenancy\Rules\InSchool;
use App\Http\Controllers\Controller;
use App\Http\Controllers\School\Students\StudentController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function index(): View
    {
        $this->authorize('viewAny', SchoolMembership::class);

        $staff = SchoolMembership::query()
            ->whereHas('roles', fn (Builder $q) => $q->whereIn('code', SystemRoles::staffRoleCodes()))
            ->with(['user', 'roles'])
            ->orderBy('id')
            ->get();

        return view('school.staff.index', ['staff' => $staff]);
    }

    public function create(): View
    {
        $this->authorize('create', SchoolMembership::class);

        return view('school.staff.create', ['roles' => $this->staffRoles()]);
    }

    public function store(Request $request, InviteMember $inviteMember): RedirectResponse
    {
        $this->authorize('create', SchoolMembership::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'in:'.implode(',', SystemRoles::staffRoleCodes())],
        ]);

        $inviteMember->handle($this->currentSchool->require(), $validated['name'], $validated['email'], $validated['roles']);

        return redirect()->route('school.staff.index')->with('status', __('Invitation sent to :email.', ['email' => $validated['email']]));
    }

    public function edit(SchoolMembership $membership): View
    {
        $this->authorize('update', $membership);

        return view('school.staff.edit', [
            'membership' => $membership->load(['user', 'roles']),
            'roles' => $this->staffRoles(),
            'profile' => StaffProfile::firstWhere('user_id', $membership->user_id),
            'campuses' => StudentController::campusChoices($membership->campus_id),
        ]);
    }

    public function update(Request $request, SchoolMembership $membership, UpdateMemberRoles $updateRoles): RedirectResponse
    {
        $this->authorize('update', $membership);

        $validated = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'in:'.implode(',', SystemRoles::staffRoleCodes())],
        ]);

        $updateRoles->handle($membership, $validated['roles']);

        return redirect()->route('school.staff.index')->with('status', __('Roles updated.'));
    }

    public function updateProfile(Request $request, SchoolMembership $membership): RedirectResponse
    {
        $this->authorize('update', $membership);

        $data = $request->validate([
            'employee_number' => ['nullable', 'string', 'max:50', InSchool::unique('staff_profiles', 'employee_number')->ignore($membership->user_id, 'user_id')],
            'job_title' => ['nullable', 'string', 'max:100'],
            'employment_status' => ['required', Rule::in(StaffProfile::EMPLOYMENT_STATUSES)],
            'hire_date' => ['nullable', 'date'],
            'campus_id' => ['nullable', 'integer', InSchool::exists('campuses')],
        ]);

        if (array_key_exists('campus_id', $data)) {
            $membership->update(['campus_id' => $data['campus_id']]);
            unset($data['campus_id']);
        }

        StaffProfile::updateOrCreate(['user_id' => $membership->user_id], $data);

        return back()->with('status', __('Staff profile saved.'));
    }

    public function suspend(Request $request, SchoolMembership $membership, SetMembershipStatus $setStatus): RedirectResponse
    {
        $this->authorize('update', $membership);

        $setStatus->suspend($membership, $request->user());

        return back()->with('status', __('Access suspended.'));
    }

    public function reactivate(SchoolMembership $membership, SetMembershipStatus $setStatus): RedirectResponse
    {
        $this->authorize('update', $membership);

        $setStatus->reactivate($membership);

        return back()->with('status', __('Access restored.'));
    }

    /**
     * @return Collection<int, Role>
     */
    private function staffRoles(): Collection
    {
        return Role::availableTo($this->currentSchool->require())
            ->whereIn('code', SystemRoles::staffRoleCodes())
            ->orderBy('id')
            ->get();
    }
}
