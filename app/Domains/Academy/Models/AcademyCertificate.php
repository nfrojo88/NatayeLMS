<?php

namespace App\Domains\Academy\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Proof that a student finished every lesson of an academy course. The name
 * and course title are kept as they were on the day, so a printed copy and
 * the verification page always agree.
 */
class AcademyCertificate extends Model
{
    protected $fillable = ['user_id', 'academy_course_id', 'code', 'student_name', 'course_title', 'lessons', 'issued_at'];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'lessons' => 'integer'];
    }

    /**
     * The name shown to the public: first name and the initial of the last ("Abel T.").
     */
    public function publicName(): string
    {
        $parts = preg_split('/\s+/u', trim($this->student_name)) ?: [];
        if (count($parts) < 2) {
            return $this->student_name;
        }

        return $parts[0].' '.Str::upper(mb_substr((string) end($parts), 0, 1)).'.';
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<AcademyCourse, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(AcademyCourse::class, 'academy_course_id');
    }
}
