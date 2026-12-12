<?php

namespace App\Domains\Timetable\Actions;

use App\Domains\Academics\Models\ClassOffering;
use App\Domains\Timetable\Models\TimetableEntry;
use Illuminate\Validation\ValidationException;

/**
 * Adds a lesson period for an offering, refusing clashes in the same
 * academic year and day for the section, the teacher and the room.
 */
class AddTimetableEntry
{
    public function handle(ClassOffering $offering, int $day, string $startsAt, string $endsAt, ?string $room = null): TimetableEntry
    {
        $startsAt = $this->normalise($startsAt);
        $endsAt = $this->normalise($endsAt);
        $room = $room !== null && trim($room) !== '' ? trim($room) : null;

        if ($endsAt <= $startsAt) {
            throw ValidationException::withMessages(['ends_at' => __('The period must end after it starts.')]);
        }

        $overlapping = fn () => TimetableEntry::query()
            ->where('academic_year_id', $offering->academic_year_id)
            ->where('day_of_week', $day)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt);

        if ($overlapping()->where('section_id', $offering->section_id)->exists()) {
            throw ValidationException::withMessages(['starts_at' => __('This section already has a lesson at that time.')]);
        }

        if ($offering->teacher_membership_id !== null) {
            $clash = $overlapping()->where('teacher_membership_id', $offering->teacher_membership_id)->with('section.grade')->first();

            if ($clash !== null) {
                throw ValidationException::withMessages(['starts_at' => __('The teacher is already teaching :clash at that time.', ['clash' => $clash->section->label()])]);
            }
        }

        if ($room !== null && $overlapping()->where('room', $room)->exists()) {
            throw ValidationException::withMessages(['room' => __('Room :room is already in use at that time.', ['room' => $room])]);
        }

        return TimetableEntry::create([
            'academic_year_id' => $offering->academic_year_id,
            'section_id' => $offering->section_id,
            'class_offering_id' => $offering->id,
            'day_of_week' => $day,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'subject_id' => $offering->subject_id,
            'teacher_membership_id' => $offering->teacher_membership_id,
            'room' => $room,
        ]);
    }

    private function normalise(string $time): string
    {
        return strlen($time) === 5 ? "{$time}:00" : $time;
    }
}
