<?php

namespace App\Domains\Tenancy\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Enums\SchoolStatus;
use Carbon\CarbonImmutable;
use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;

/**
 * A school is the tenant. It is not itself school-scoped.
 */
#[UseFactory(SchoolFactory::class)]
class School extends Model
{
    /** @use HasFactory<SchoolFactory> */
    use Auditable, HasFactory, SoftDeletes;

    /**
     * Settings a school admin can change, with their defaults.
     */
    public const DEFAULT_SETTINGS = [
        'campuses_enabled' => false,
        'allow_late_submissions' => true,
        'default_locale' => 'en',
        'messaging_enabled' => false,
        'require_two_factor_staff' => false,
        'report_card_rank' => false,
        'pass_mark' => 50,
        // Weekly summary for families (Decision #123): on, sent on Fridays (ISO day 5).
        'weekly_summary' => true,
        'weekly_summary_day' => 5,
    ];

    protected $fillable = [
        'name', 'code', 'slug', 'email', 'phone', 'website', 'logo_path',
        'address', 'city', 'country', 'timezone', 'status', 'settings_json',
    ];

    protected function casts(): array
    {
        return [
            'status' => SchoolStatus::class,
            'settings_json' => 'array',
        ];
    }

    /**
     * Today's date in the school's time zone.
     */
    public function tz(): string
    {
        return $this->timezone ?: config('app.timezone');
    }

    /**
     * A date-time typed in the school's local time, as UTC.
     */
    public function parseLocal(?string $value): ?CarbonImmutable
    {
        return $value === null || $value === '' ? null : CarbonImmutable::parse($value, $this->tz())->utc();
    }

    /**
     * A stored (UTC) time in the school's local time, for display or a
     * datetime-local input.
     */
    public function local(?\DateTimeInterface $value, string $format = 'M j, Y H:i'): string
    {
        return $value === null ? '' : CarbonImmutable::instance($value)->setTimezone($this->tz())->translatedFormat($format);
    }

    public function today(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone ?: config('app.timezone'))->startOfDay();
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return Arr::get(
            array_merge(self::DEFAULT_SETTINGS, $this->settings_json ?? []),
            $key,
            $default ?? Arr::get(self::DEFAULT_SETTINGS, $key),
        );
    }

    /**
     * @return HasMany<SchoolMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(SchoolMembership::class);
    }

    /**
     * @return HasMany<Campus, $this>
     */
    public function campuses(): HasMany
    {
        return $this->hasMany(Campus::class);
    }
}
