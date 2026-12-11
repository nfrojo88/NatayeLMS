<?php

namespace App\Domains\Tenancy\Actions;

use App\Domains\Academics\Actions\ApplyStructureTemplate;
use App\Domains\Access\Actions\InviteMember;
use App\Domains\Access\SystemRoles;
use App\Domains\Grading\Actions\ApplyGradingTemplate;
use App\Domains\Tenancy\Enums\SchoolStatus;
use App\Domains\Tenancy\Models\School;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Platform admin creates a school (status: pending) and invites its first
 * School Admin (Blueprint §5.4, school onboarding steps 1–3). The school
 * starts with the editable Primary/Secondary grade template and an A–F
 * grading scale.
 */
class OnboardSchool
{
    public function __construct(
        private readonly InviteMember $inviteMember,
        private readonly ApplyStructureTemplate $applyTemplate,
        private readonly ApplyGradingTemplate $applyGrading,
    ) {}

    /**
     * @param  array{name: string, code: string, timezone: string, email?: string|null, phone?: string|null, city?: string|null, country?: string|null, admin_name: string, admin_email: string}  $data
     */
    public function handle(array $data): School
    {
        return DB::transaction(function () use ($data) {
            $school = School::create([
                'name' => $data['name'],
                'code' => Str::upper($data['code']),
                'slug' => $this->uniqueSlug($data['name']),
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'city' => $data['city'] ?? null,
                'country' => $data['country'] ?? null,
                'timezone' => $data['timezone'],
                'status' => SchoolStatus::Pending,
                'settings_json' => School::DEFAULT_SETTINGS,
            ]);

            $this->applyTemplate->handle($school);
            $this->applyGrading->handle($school);

            $this->inviteMember->handle($school, $data['admin_name'], $data['admin_email'], [SystemRoles::SCHOOL_ADMIN]);

            return $school;
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'school';
        $slug = $base;
        $i = 2;

        while (School::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
