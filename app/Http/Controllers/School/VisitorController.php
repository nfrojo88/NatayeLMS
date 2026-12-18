<?php

namespace App\Http\Controllers\School;

use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Notifications\SchoolNotification;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Enums\MembershipStatus;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Domains\Visitors\Enums\VisitPurpose;
use App\Domains\Visitors\Models\Visitor;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The visitor log at reception (Decision #110).
 */
class VisitorController extends Controller
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    public function index(Request $request): View
    {
        $date = $this->date($request);

        return view('school.visitors.index', [
            'date' => $date,
            'isToday' => $date === $this->currentSchool->require()->today()->toDateString(),
            'onSite' => Visitor::onSite()->with('host.user')->orderBy('signed_in_at')->get(),
            'log' => $this->log($date),
            'hosts' => self::hostOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{7,}$/'],
            'organisation' => ['nullable', 'string', 'max:120'],
            'purpose' => ['required', Rule::enum(VisitPurpose::class)],
            'host_membership_id' => ['nullable', 'integer'],
            'visiting' => ['nullable', 'string', 'max:120'],
            'badge' => ['nullable', 'string', 'max:20'],
            'id_checked' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
        $host = isset($data['host_membership_id']) ? self::hostOptions()->firstWhere('id', (int) $data['host_membership_id']) : null;
        if (isset($data['host_membership_id']) && $host === null) {
            throw ValidationException::withMessages(['host_membership_id' => __('Choose a member of staff from the list.')]);
        }
        $badge = filled($data['badge'] ?? null) ? trim($data['badge']) : null;
        if ($badge !== null && Visitor::onSite()->where('badge', $badge)->exists()) {
            throw ValidationException::withMessages(['badge' => __('Badge :badge is with someone still on site.', ['badge' => $badge])]);
        }

        $visitor = Visitor::create([
            'full_name' => trim($data['full_name']),
            'phone' => $data['phone'] ?? null,
            'organisation' => $data['organisation'] ?? null,
            'purpose' => $data['purpose'],
            'host_membership_id' => $host?->id,
            'visiting' => $host === null ? ($data['visiting'] ?? null) : null,
            'badge' => $badge,
            'id_checked' => $request->boolean('id_checked'),
            'note' => $data['note'] ?? null,
            'signed_in_at' => now(),
            'signed_in_by_membership_id' => $this->currentSchool->membership()?->id,
        ]);

        if ($host?->user !== null) {
            $school = $this->currentSchool->require();
            $who = $visitor->full_name.($visitor->organisation ? " ({$visitor->organisation})" : '');
            $host->user->notify(new SchoolNotification($school->id, $school->name, SchoolNotification::KIND_VISITOR,
                'Visitor at reception', "{$who} is here to see you. Reason: {$visitor->purpose->label()}.", route('dashboard')));
        }

        return back()->with('status', $host?->user !== null
            ? __(':name signed in. :host has been told.', ['name' => $visitor->full_name, 'host' => $host->user->name])
            : __(':name signed in.', ['name' => $visitor->full_name]));
    }

    public function signOut(Visitor $visitor): RedirectResponse
    {
        if ($visitor->signed_out_at === null) {
            $visitor->update(['signed_out_at' => now(), 'signed_out_by_membership_id' => $this->currentSchool->membership()?->id]);
        }

        return back()->with('status', __(':name signed out.', ['name' => $visitor->full_name]));
    }

    public function signOutAll(): RedirectResponse
    {
        $count = Visitor::onSite()->update(['signed_out_at' => now(), 'signed_out_by_membership_id' => $this->currentSchool->membership()?->id]);

        return back()->with('status', trans_choice('{0} Nobody was still signed in.|{1} :count visitor signed out.|[2,*] :count visitors signed out.', $count));
    }

    public function print(Request $request): View
    {
        $date = $this->date($request);

        return view('school.print.visitors', ['date' => $date, 'log' => $this->log($date)]);
    }

    /**
     * Staff who can be visited: members with a staff role who are not suspended.
     *
     * @return Collection<int, SchoolMembership>
     */
    public static function hostOptions(): Collection
    {
        return SchoolMembership::query()
            ->where('membership_status', '!=', MembershipStatus::Suspended)
            ->whereHas('roles', fn (Builder $q) => $q->whereIn('code', SystemRoles::staffRoleCodes()))
            ->with('user')->get()->sortBy('user.name')->values();
    }

    private function date(Request $request): string
    {
        $value = (string) $request->query('date', '');
        $today = $this->currentSchool->require()->today()->toDateString();

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 && $value <= $today ? $value : $today;
    }

    /** @return Collection<int, Visitor> */
    private function log(string $date): Collection
    {
        $school = $this->currentSchool->require();
        $from = $school->parseLocal("{$date} 00:00");

        return Visitor::where('signed_in_at', '>=', $from)->where('signed_in_at', '<', CarbonImmutable::instance($from)->addDay())
            ->with('host.user', 'signedInBy.user')->orderBy('signed_in_at')->get();
    }
}
