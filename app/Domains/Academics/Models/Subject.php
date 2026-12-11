<?php

namespace App\Domains\Academics\Models;

use App\Domains\Audit\Concerns\Auditable;
use App\Domains\Tenancy\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use Auditable, BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'code', 'description', 'status'];

    protected $attributes = ['status' => 'active'];
}
