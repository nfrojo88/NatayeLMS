<?php

namespace Database\Factories;

use App\Domains\People\Enums\StudentStatus;
use App\Domains\People\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        return [
            'admission_number' => 'ADM-'.fake()->unique()->numerify('#####'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'date_of_birth' => fake()->dateTimeBetween('-17 years', '-6 years')->format('Y-m-d'),
            'admission_date' => now()->toDateString(),
            'status' => StudentStatus::Applicant,
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => StudentStatus::Active]);
    }
}
