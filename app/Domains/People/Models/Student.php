<?php

namespace App\Domains\People\Models;

use App\Domains\Academics\Enums\EnrollmentStatus;
use App\Domains\Academics\Models\Enrollment;
use App\Domains\Audit\Concerns\Auditable;
use App\Domains\People\Enums\StudentStatus;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use App\Domains\Tenancy\Models\Campus;
use App\Models\User;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseFactory(StudentFactory::class)]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use Auditable, BelongsToSchool, HasFactory, SoftDeletes;

    protected $fillable = [
        'school_id', 'user_id', 'campus_id', 'admission_number', 'first_name', 'middle_name',
        'last_name', 'date_of_birth', 'gender', 'photo_path', 'admission_date', 'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => StudentStatus::class,
            'date_of_birth' => 'date',
            'admission_date' => 'date',
        ];
    }

    public function fullName(): string
    {
        return collect([$this->first_name, $this->middle_name, $this->last_name])->filter()->join(' ');
    }

    /**
     * @return BelongsTo<Campus, $this>
     */
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * @return HasOne<Enrollment, $this>
     */
    public function activeEnrollment(): HasOne
    {
        return $this->hasOne(Enrollment::class)
            ->where('status', EnrollmentStatus::Active)
            ->latestOfMany('enrollment_date');
    }

    /**
     * @return BelongsToMany<Guardian, $this>
     */
    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'student_guardians')
            ->using(StudentGuardian::class)
            ->withPivot(['id', 'school_id', 'relationship', 'is_primary', 'can_pick_up', 'can_view_academic', 'can_receive_notifications', 'verified_at', 'verified_by_user_id'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<StudentGuardian, $this>
     */
    public function guardianLinks(): HasMany
    {
        return $this->hasMany(StudentGuardian::class);
    }

    /**
     * @return HasMany<StudentStatusChange, $this>
     */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(StudentStatusChange::class)->latest('changed_at')->latest('id');
    }
}
