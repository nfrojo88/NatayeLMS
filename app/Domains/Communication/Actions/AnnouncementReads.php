<?php

namespace App\Domains\Communication\Actions;

use App\Domains\Access\SystemRoles;
use App\Domains\Communication\Enums\AnnouncementStatus;
use App\Domains\Communication\Models\Announcement;
use App\Domains\Communication\Models\AnnouncementRead;
use App\Domains\People\Models\Guardian;
use App\Domains\Tenancy\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Read receipts for announcements (Decision #86).
 *
 * A read is recorded the first time a member of the audience opens a
 * published announcement (web page or app). The author sees how much of the
 * audience has read it and who has not, to follow up by phone. The audience
 * is worked out when the receipts are looked at, so people who joined later
 * count too, and those who left do not.
 */
class AnnouncementReads
{
    public const GROUPS = ['parents', 'students', 'staff'];

    public const UNREAD_LIST_LIMIT = 200;

    public function __construct(private readonly AnnouncementAudienceResolver $audience) {}

    /**
     * Record that the user opened the announcement (once; later opens keep
     * the first time).
     */
    public function record(Announcement $announcement, User $user): void
    {
        if ($announcement->status !== AnnouncementStatus::Published || $announcement->created_by_user_id === $user->id) {
            return;
        }

        AnnouncementRead::query()->insertOrIgnore([
            'school_id' => $announcement->school_id,
            'announcement_id' => $announcement->id,
            'user_id' => $user->id,
            'read_at' => now(),
        ]);
    }

    /**
     * Which of these announcements the user has opened.
     *
     * @param  iterable<Announcement>  $announcements
     * @return Collection<int, int> announcement ids
     */
    public function readIds(iterable $announcements, User $user): Collection
    {
        $ids = collect($announcements)->pluck('id');

        return $ids->isEmpty() ? collect() : AnnouncementRead::where('user_id', $user->id)
            ->whereIn('announcement_id', $ids)
            ->pluck('announcement_id');
    }

    /**
     * @return array{total: int, read: int, groups: array<string, array{total: int, read: int}>, unread: Collection<int, array{name: string, group: string, detail: ?string}>, unreadCount: int}
     */
    public function summary(Announcement $announcement, bool $withPhones): array
    {
        $recipients = $this->audience->recipients($announcement);
        $readUserIds = AnnouncementRead::where('announcement_id', $announcement->id)
            ->whereIn('user_id', $recipients->pluck('id'))
            ->pluck('user_id')
            ->flip();

        $roleCodes = SchoolMembership::whereIn('user_id', $recipients->pluck('id'))
            ->with('roles')
            ->get()
            ->mapWithKeys(fn (SchoolMembership $m) => [$m->user_id => $m->roles->pluck('code')]);
        $staffCodes = SystemRoles::staffRoleCodes();

        $groupOf = function (User $user) use ($roleCodes, $staffCodes): string {
            $codes = $roleCodes->get($user->id, collect());

            return match (true) {
                $codes->intersect($staffCodes)->isNotEmpty() => 'staff',
                $codes->contains(SystemRoles::STUDENT) => 'students',
                default => 'parents',
            };
        };

        $groups = array_fill_keys(self::GROUPS, ['total' => 0, 'read' => 0]);
        $unread = collect();

        foreach ($recipients as $user) {
            $group = $groupOf($user);
            $groups[$group]['total']++;

            if ($readUserIds->has($user->id)) {
                $groups[$group]['read']++;
            } else {
                $unread->push(['user' => $user, 'group' => $group]);
            }
        }

        $unreadCount = $unread->count();
        $unread = $unread->sortBy([['group', 'asc'], fn ($a, $b) => strcasecmp($a['user']->name, $b['user']->name)])
            ->take(self::UNREAD_LIST_LIMIT)
            ->values();

        $guardians = Guardian::whereIn('user_id', $unread->where('group', 'parents')->pluck('user.id'))
            ->with(['studentLinks' => fn ($q) => $q->whereNotNull('verified_at')->with('student')])
            ->get()
            ->keyBy('user_id');

        return [
            'total' => $recipients->count(),
            'read' => $readUserIds->count(),
            'groups' => array_filter($groups, fn ($g) => $g['total'] > 0),
            'unreadCount' => $unreadCount,
            'unread' => $unread->map(function (array $row) use ($guardians, $withPhones) {
                $guardian = $guardians->get($row['user']->id);
                $detail = $guardian === null ? null : collect([
                    $guardian->studentLinks->map(fn ($link) => $link->student->fullName())->implode(', '),
                    $withPhones ? $guardian->phone : null,
                ])->filter()->implode(' · ');

                return ['name' => $row['user']->name, 'group' => $row['group'], 'detail' => $detail ?: null];
            }),
        ];
    }
}
