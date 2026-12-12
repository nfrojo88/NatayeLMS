<?php

namespace App\Http\Controllers\School\Students;

use App\Domains\People\Actions\UpdateGuardian;
use App\Domains\People\Actions\VerifyGuardianLink;
use App\Domains\People\Models\Guardian;
use App\Domains\People\Models\StudentGuardian;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Tenancy\Rules\InSchool;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Guardians across the school (Decision #80): find them, verify many links
 * at once, correct details and set what each link allows.
 */
class GuardianController extends Controller
{
    public const STATUSES = ['waiting', 'active', 'invited', 'no_email', 'not_invited'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ]);

        $guardians = Guardian::query()
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where(fn (Builder $q) => $q
                ->where('full_name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhereHas('studentLinks.student', fn (Builder $s) => $s
                    ->where('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhere('admission_number', 'like', "%{$term}%"))))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => self::filterStatus($q, $status))
            ->with(['user', 'studentLinks.student'])
            ->orderBy('full_name')
            ->paginate(50)
            ->withQueryString();

        return view('school.guardians.index', [
            'guardians' => $guardians,
            'filters' => $filters,
            'summary' => [
                'guardians' => Guardian::count(),
                'waiting' => StudentGuardian::whereNull('verified_at')->count(),
                'active' => self::filterStatus(Guardian::query(), 'active')->count(),
                'invited' => self::filterStatus(Guardian::query(), 'invited')->count(),
                'no_email' => self::filterStatus(Guardian::query(), 'no_email')->count(),
            ],
        ]);
    }

    /**
     * @param  Builder<Guardian>  $query
     * @return Builder<Guardian>
     */
    private static function filterStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            'waiting' => $query->whereHas('studentLinks', fn (Builder $l) => $l->whereNull('verified_at')),
            'active' => $query->whereHas('user', fn (Builder $u) => $u->whereNotNull('password')),
            'invited' => $query->whereHas('user', fn (Builder $u) => $u->whereNull('password')),
            'no_email' => $query->whereNull('user_id')->whereNull('email'),
            'not_invited' => $query->whereNull('user_id')->whereNotNull('email'),
        };
    }

    public function show(Guardian $guardian): View
    {
        $guardian->load(['user', 'studentLinks.student', 'studentLinks.verifiedBy']);

        return view('school.guardians.show', [
            'guardian' => $guardian,
            'membership' => $guardian->user_id === null ? null : SchoolMembership::where('user_id', $guardian->user_id)->first(),
        ]);
    }

    public function update(Request $request, Guardian $guardian, UpdateGuardian $updateGuardian): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32', InSchool::unique('guardians', 'phone')->ignore($guardian->id)],
            'email' => ['nullable', 'email', 'max:255', InSchool::unique('guardians', 'email')->ignore($guardian->id)],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        if (blank($data['phone'] ?? null) && blank($guardian->user_id === null ? ($data['email'] ?? null) : $guardian->email)) {
            return back()->withErrors(['phone' => __('Give the guardian\'s phone number or email.')])->withInput();
        }

        $invited = $updateGuardian->handle($guardian, $data);

        return back()->with('status', $invited
            ? __('Details saved. :name was invited to the parent portal.', ['name' => $guardian->full_name])
            : __('Details saved.'));
    }

    public function updateLink(Request $request, Guardian $guardian, StudentGuardian $link): RedirectResponse
    {
        abort_unless($link->guardian_id === $guardian->id, 404);

        $data = $request->validate([
            'relationship' => ['required', 'string', 'max:50'],
            'is_primary' => ['boolean'],
            'can_pick_up' => ['boolean'],
            'can_view_academic' => ['boolean'],
            'can_receive_notifications' => ['boolean'],
        ]);
        $data = array_merge(['is_primary' => false, 'can_pick_up' => false, 'can_view_academic' => false, 'can_receive_notifications' => false], $data);

        DB::transaction(function () use ($link, $data) {
            if ($data['is_primary']) {
                StudentGuardian::where('student_id', $link->student_id)->where('id', '!=', $link->id)->where('is_primary', true)->get()
                    ->each(fn (StudentGuardian $other) => $other->update(['is_primary' => false]));
            }
            $link->update($data);
        });

        return back()->with('status', __('Link to :student saved.', ['student' => $link->student->fullName()]));
    }

    public function verifyMany(Request $request, VerifyGuardianLink $verify): RedirectResponse
    {
        $data = $request->validate([
            'link_ids' => ['required', 'array', 'min:1', 'max:200'],
            'link_ids.*' => ['integer', InSchool::exists('student_guardians')],
        ]);

        $verified = 0;
        $links = StudentGuardian::whereIn('id', $data['link_ids'])->whereNull('verified_at')->with('guardian')->get();
        foreach ($links as $link) {
            $verify->handle($link);
            $verified++;
        }
        $withEmail = $links->filter(fn (StudentGuardian $l) => $l->guardian->email !== null)->pluck('guardian_id')->unique()->count();

        return back()->with('status', trans_choice('{0} Nothing to verify.|{1} :count link verified; :invited guardians with an email were invited.|[2,*] :count links verified; :invited guardians with an email were invited.', $verified, ['invited' => $withEmail]));
    }
}
