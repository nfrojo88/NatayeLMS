<?php

namespace App\Http\Controllers\School;

use App\Domains\Academics\Models\AcademicYear;
use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Communication\Actions\AnnouncementAudienceResolver;
use App\Domains\Communication\Actions\AnnouncementReads;
use App\Domains\Communication\Actions\PublishAnnouncement;
use App\Domains\Communication\Enums\AnnouncementAudience;
use App\Domains\Communication\Enums\AnnouncementStatus;
use App\Domains\Communication\Models\Announcement;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * School-wide announcements (announcements.manage) and class announcements
 * by teachers for their own classes (announcements.class).
 */
class AnnouncementController extends Controller
{
    public function __construct(
        private readonly CurrentSchool $currentSchool,
        private readonly AnnouncementAudienceResolver $audience,
        private readonly AnnouncementReads $reads,
    ) {}

    /**
     * What the signed-in member can read.
     */
    public function index(): View
    {
        $announcements = $this->audience
            ->visibleTo(Announcement::live(), $this->currentSchool->membership())
            ->latest('published_at')
            ->paginate(20);

        return view('school.announcements.index', [
            'announcements' => $announcements,
            'readIds' => $this->reads->readIds($announcements->items(), auth()->user())->flip(),
            'canWrite' => $this->canWrite(),
        ]);
    }

    public function manage(): View
    {
        abort_unless($this->canWrite(), 403);

        return view('school.announcements.manage', [
            'announcements' => Announcement::query()
                ->when(Gate::denies('announcements.manage'), fn (Builder $q) => $q->where('created_by_user_id', auth()->id()))
                ->with('createdBy')
                ->withCount('reads')
                ->latest()
                ->paginate(25),
        ]);
    }

    public function show(Announcement $announcement): View
    {
        $visible = $announcement->isLive()
            && $this->audience->visibleTo(Announcement::whereKey($announcement->id), $this->currentSchool->membership())->exists();

        abort_unless($visible || $this->canManage($announcement), 404);

        if ($visible) {
            $this->reads->record($announcement, auth()->user());
        }

        $canManage = $this->canManage($announcement);

        return view('school.announcements.show', [
            'announcement' => $announcement->load('createdBy'),
            'offerings' => $this->offeringLabels($announcement->targetOfferingIds()),
            'canManage' => $canManage,
            // Read receipts for whoever manages it, once it is published (Decision #86).
            'receipts' => $canManage && $announcement->status !== AnnouncementStatus::Draft
                ? $this->reads->summary($announcement->load('targets'), Gate::allows('guardians.manage'))
                : null,
        ]);
    }

    public function create(): View
    {
        abort_unless($this->canWrite(), 403);

        return view('school.announcements.form', [
            'announcement' => new Announcement(['audience_type' => $this->audiences()[0]]),
            'audiences' => $this->audiences(),
            'offerings' => $this->allowedOfferings(),
            'selectedOfferings' => collect(old('offering_ids', [])),
        ]);
    }

    public function store(Request $request, PublishAnnouncement $publish): RedirectResponse
    {
        abort_unless($this->canWrite(), 403);

        [$data, $offeringIds] = $this->validated($request);

        $announcement = DB::transaction(function () use ($data, $offeringIds) {
            $announcement = Announcement::create($data + ['created_by_user_id' => auth()->id()]);
            $this->syncTargets($announcement, $offeringIds);

            return $announcement;
        });

        if ($request->input('action') === 'publish') {
            $publish->handle($announcement->load('targets'));

            return redirect()->route('school.announcements.show', $announcement)->with('status', __('Announcement published.'));
        }

        return redirect()->route('school.announcements.edit', $announcement)->with('status', __('Draft saved.'));
    }

    public function edit(Announcement $announcement): View
    {
        abort_unless($this->canManage($announcement) && $announcement->status === AnnouncementStatus::Draft, 403);

        return view('school.announcements.form', [
            'announcement' => $announcement,
            'audiences' => $this->audiences(),
            'offerings' => $this->allowedOfferings(),
            'selectedOfferings' => collect(old('offering_ids', $announcement->targetOfferingIds())),
        ]);
    }

    public function update(Request $request, Announcement $announcement, PublishAnnouncement $publish): RedirectResponse
    {
        abort_unless($this->canManage($announcement) && $announcement->status === AnnouncementStatus::Draft, 403);

        [$data, $offeringIds] = $this->validated($request);

        DB::transaction(function () use ($announcement, $data, $offeringIds) {
            $announcement->update($data);
            $this->syncTargets($announcement, $offeringIds);
        });

        if ($request->input('action') === 'publish') {
            $publish->handle($announcement->load('targets'));

            return redirect()->route('school.announcements.show', $announcement)->with('status', __('Announcement published.'));
        }

        return back()->with('status', __('Draft saved.'));
    }

    public function archive(Announcement $announcement): RedirectResponse
    {
        abort_unless($this->canManage($announcement), 403);

        $announcement->update(['status' => AnnouncementStatus::Archived]);

        return redirect()->route('school.announcements.manage')->with('status', __('Announcement archived.'));
    }

    /**
     * @return array{0: array<string, mixed>, 1: list<int>}
     */
    private function validated(Request $request): array
    {
        $allowedOfferingIds = $this->allowedOfferings()->pluck('id')->all();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:10000'],
            'audience_type' => ['required', Rule::in(array_map(fn ($a) => $a->value, $this->audiences()))],
            'offering_ids' => ['nullable', 'required_if:audience_type,class', 'array'],
            'offering_ids.*' => ['integer', Rule::in($allowedOfferingIds)],
            'expires_at' => ['nullable', 'date'],
            'action' => ['required', Rule::in(['save', 'publish'])],
        ]);

        $offeringIds = $data['audience_type'] === AnnouncementAudience::Classes->value
            ? array_values(array_unique(array_map('intval', $data['offering_ids'] ?? [])))
            : [];

        // The form's time is the school's local time.
        $expiresAt = isset($data['expires_at'])
            ? Carbon::parse($data['expires_at'], $this->currentSchool->require()->timezone ?: config('app.timezone'))->utc()
            : null;

        if ($expiresAt?->isPast()) {
            throw ValidationException::withMessages(['expires_at' => __('Choose a time in the future.')]);
        }

        return [[
            'title' => $data['title'],
            'body' => $data['body'],
            'audience_type' => $data['audience_type'],
            'expires_at' => $expiresAt,
        ], $offeringIds];
    }

    /**
     * @param  list<int>  $offeringIds
     */
    private function syncTargets(Announcement $announcement, array $offeringIds): void
    {
        $announcement->targets()->delete();

        foreach ($offeringIds as $id) {
            $announcement->targets()->create(['target_type' => Announcement::TARGET_CLASS_OFFERING, 'target_id' => $id]);
        }
    }

    /**
     * @return list<AnnouncementAudience>
     */
    private function audiences(): array
    {
        return Gate::allows('announcements.manage')
            ? AnnouncementAudience::cases()
            : [AnnouncementAudience::Classes];
    }

    /**
     * Classes of the current year the member may address.
     *
     * @return Collection<int, ClassOffering>
     */
    private function allowedOfferings(): Collection
    {
        $year = AcademicYear::where('is_current', true)->first();

        if ($year === null) {
            return collect();
        }

        return ClassOffering::where('academic_year_id', $year->id)
            ->when(Gate::denies('announcements.manage'), fn (Builder $q) => $q->where('teacher_membership_id', $this->currentSchool->membership()->id))
            ->with(['subject', 'section.grade'])
            ->get()
            ->sortBy(fn (ClassOffering $o) => $o->label())
            ->values();
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, string>
     */
    private function offeringLabels(array $ids): Collection
    {
        return ClassOffering::whereIn('id', $ids)->with(['subject', 'section.grade'])->get()->map->label();
    }

    private function canWrite(): bool
    {
        return Gate::any(['announcements.manage', 'announcements.class']);
    }

    private function canManage(Announcement $announcement): bool
    {
        return Gate::allows('announcements.manage')
            || (Gate::allows('announcements.class') && $announcement->created_by_user_id === auth()->id());
    }
}
