<?php

namespace App\Domains\People\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class StaffProfile extends Model
{
    use Auditable, BelongsToSchool;

    public const EMPLOYMENT_STATUSES = ['active', 'on_leave', 'terminated'];

    protected $fillable = ['school_id', 'user_id', 'employee_number', 'job_title', 'employment_status', 'hire_date'];

    protected function casts(): array
    {
        return ['hire_date' => 'date'];
    }
}
