<?php

namespace Database\Factories;

use App\Domains\Tenancy\Enums\SchoolStatus;
use App\Domains\Tenancy\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    protected $model = School::class;

    public function definition(): array
    {
        $name = fake()->unique()->company().' School';

        return [
            'name' => $name,
            'code' => Str::upper(Str::random(6)),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'email' => fake()->companyEmail(),
            'timezone' => 'Africa/Addis_Ababa',
            'status' => SchoolStatus::Active,
            'settings_json' => School::DEFAULT_SETTINGS,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => SchoolStatus::Pending]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => SchoolStatus::Suspended]);
    }
}
