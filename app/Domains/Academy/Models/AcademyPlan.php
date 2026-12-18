<?php

namespace App\Domains\Academy\Models;

use App\Domains\Academy\Enums\Audience;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A price list entry: who it is for, how many months, and the price in birr.
 */
class AcademyPlan extends Model
{
    protected $fillable = ['name', 'audience', 'months', 'price_birr', 'description', 'is_active'];

    protected $attributes = ['description' => null, 'is_active' => true];

    protected function casts(): array
    {
        return ['audience' => Audience::class, 'months' => 'integer', 'price_birr' => 'integer', 'is_active' => 'boolean'];
    }

    /** @param Builder<AcademyPlan> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function priceLabel(): string
    {
        return __(':amount Birr', ['amount' => number_format($this->price_birr)]);
    }

    public function lengthLabel(): string
    {
        return trans_choice('{1} :count month|[2,*] :count months', $this->months);
    }
}
