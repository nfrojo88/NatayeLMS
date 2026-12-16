<?php

namespace App\Http\Controllers\School\Classroom;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Learning\ClassProgress;
use App\Domains\Tenancy\CurrentSchool;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Lesson progress of a class's students, for whoever teaches the class's
 * course (Decision #91).
 */
class ClassProgressController extends Controller
{
    public function __invoke(ClassOffering $offering, ClassProgress $progress, CurrentSchool $currentSchool): View
    {
        $this->authorize('teach', $offering);

        $offering->load(['subject', 'section.grade', 'courseSection.course']);

        return view('school.classes.progress', ['offering' => $offering, 'school' => $currentSchool->require()] + $progress->forOffering($offering));
    }
}
