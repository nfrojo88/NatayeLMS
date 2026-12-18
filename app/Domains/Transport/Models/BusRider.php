<?php

namespace App\Domains\Transport\Models;

use App\Domains\People\Models\Student;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A student who takes a school bus (Decision #108). One route per student.
 */
class BusRider extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'bus_route_id', 'bus_stop_id', 'student_id', 'added_by_user_id'];

    /** @return BelongsTo<BusRoute, $this> */
    public function route(): BelongsTo
    {
        return $this->belongsTo(BusRoute::class, 'bus_route_id');
    }

    /** @return BelongsTo<BusStop, $this> */
    public function stop(): BelongsTo
    {
        return $this->belongsTo(BusStop::class, 'bus_stop_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
