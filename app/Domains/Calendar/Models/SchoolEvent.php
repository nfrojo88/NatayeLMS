<?php

namespace App\Domains\Calendar\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Calendar\Enums\EventAudience;
use App\Domains\Calendar\Enums\EventCategory;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\SchoolMembership;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SchoolEvent extends Model
{
    use Auditable, BelongsToSchool;

    public const MAX_DAYS = 120;

    protected $fillable = [
        'school_id', 'title', 'description', 'category', 'starts_on', 'ends_on', 'audience', 'created_by_membership_id',
    ];

    protected $attributes = ['audience' => 'everyone', 'description' => null];

    protected function casts(): array
    {
        return [
            'category' => EventCategory::class,
            'audience' => EventAudience::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    /**
     * Events a member may see: staff see every event, students and
     * guardians only those for everyone.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, ?SchoolMembership $membership): Builder
    {
        return $membership?->isStaff()
            ? $query
            : $query->where('audience', EventAudience::Everyone);
    }

    /**
     * Events touching the days from $from to $to (inclusive).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeBetween(Builder $query, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $query->whereDate('starts_on', '<=', $to->toDateString())
            ->whereDate('ends_on', '>=', $from->toDateString())
            ->orderBy('starts_on')->orderBy('id');
    }

    /**
     * The holiday or closure covering a day, if any (for the current school).
     */
    public static function noClassesOn(CarbonInterface $day): ?self
    {
        return self::query()
            ->whereIn('category', array_map(fn (EventCategory $c) => $c->value, array_filter(EventCategory::cases(), fn (EventCategory $c) => $c->noClasses())))
            ->between($day, $day)
            ->first();
    }

    public function covers(CarbonInterface $day): bool
    {
        $date = $day->toDateString();

        return $this->starts_on->toDateString() <= $date && $this->ends_on->toDateString() >= $date;
    }

    public function dateLabel(): string
    {
        if ($this->starts_on->isSameDay($this->ends_on)) {
            return $this->starts_on->translatedFormat('D, M j, Y');
        }

        return $this->starts_on->translatedFormat('M j').' – '.$this->ends_on->translatedFormat('M j, Y');
    }
}
