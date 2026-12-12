<?php

namespace App\Domains\People\Actions;

use App\Domains\People\Models\Guardian;
use App\Domains\People\Models\Student;
use App\Domains\People\Models\StudentGuardian;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Links a guardian to a student. An existing guardian of the school with the
 * same email or phone is reused, so one parent of several children is one record.
 * New links start unverified.
 */
class LinkGuardian
{
    /**
     * @param  array{full_name: string, email?: string|null, phone?: string|null, address?: string|null, relationship: string, is_primary?: bool, can_pick_up?: bool, can_view_academic?: bool, can_receive_notifications?: bool}  $data
     */
    public function handle(Student $student, array $data): StudentGuardian
    {
        $email = isset($data['email']) && $data['email'] !== '' ? mb_strtolower(trim($data['email'])) : null;
        $phone = isset($data['phone']) && $data['phone'] !== '' ? trim($data['phone']) : null;

        if ($email === null && $phone === null) {
            throw ValidationException::withMessages(['guardian_phone' => __('Give the guardian\'s phone number or email.')]);
        }

        return DB::transaction(function () use ($student, $data, $email, $phone) {
            $guardian = Guardian::query()
                ->where(fn ($q) => $q
                    ->when($email, fn ($q) => $q->orWhere('email', $email))
                    ->when($phone, fn ($q) => $q->orWhere('phone', $phone)))
                ->first();

            $guardian ??= Guardian::create([
                'full_name' => $data['full_name'],
                'email' => $email,
                'phone' => $phone,
                'address' => $data['address'] ?? null,
            ]);

            if (StudentGuardian::where('student_id', $student->id)->where('guardian_id', $guardian->id)->exists()) {
                throw ValidationException::withMessages(['guardian_name' => __(':guardian is already linked to this student.', ['guardian' => $guardian->full_name])]);
            }

            if (! empty($data['is_primary'])) {
                StudentGuardian::where('student_id', $student->id)->where('is_primary', true)->get()
                    ->each(fn (StudentGuardian $link) => $link->update(['is_primary' => false]));
            }

            return StudentGuardian::create([
                'student_id' => $student->id,
                'guardian_id' => $guardian->id,
                'relationship' => $data['relationship'],
                'is_primary' => (bool) ($data['is_primary'] ?? false),
                'can_pick_up' => (bool) ($data['can_pick_up'] ?? true),
                'can_view_academic' => (bool) ($data['can_view_academic'] ?? true),
                'can_receive_notifications' => (bool) ($data['can_receive_notifications'] ?? true),
            ]);
        });
    }
}
