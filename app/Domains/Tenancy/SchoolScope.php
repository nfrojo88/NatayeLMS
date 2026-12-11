<?php

namespace App\Domains\Tenancy;

use App\Domains\Tenancy\Exceptions\MissingSchoolContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class SchoolScope implements Scope
{
    /**
     * @param  Builder<Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $schoolId = app(CurrentSchool::class)->id();

        if ($schoolId === null) {
            throw MissingSchoolContext::forModel($model::class);
        }

        $builder->where($model->qualifyColumn('school_id'), $schoolId);
    }
}
