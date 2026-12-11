<?php

namespace App\Domains\Tenancy\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class Campus extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'code', 'address', 'status'];
}
