<?php

namespace App\Domains\Audit;

use App\Domains\Audit\Models\AuditLog;
use App\Domains\Tenancy\CurrentSchool;
use App\Domains\Tenancy\Models\School;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public function __construct(private readonly CurrentSchool $currentSchool) {}

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function record(
        string $action,
        Model|string $entity,
        ?array $old = null,
        ?array $new = null,
        ?int $schoolId = null,
    ): AuditLog {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return AuditLog::create([
            'school_id' => $schoolId ?? $this->schoolIdFor($entity),
            'actor_user_id' => Auth::id(),
            'action' => $action,
            'entity_type' => $entity instanceof Model ? $entity->getMorphClass() : $entity,
            'entity_id' => $entity instanceof Model ? $entity->getKey() : null,
            'old_values_json' => $old,
            'new_values_json' => $new,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    private function schoolIdFor(Model|string $entity): ?int
    {
        if ($entity instanceof School) {
            return $entity->id;
        }

        if ($entity instanceof Model && isset($entity->getAttributes()['school_id'])) {
            return (int) $entity->getAttributes()['school_id'];
        }

        return $this->currentSchool->id();
    }
}
