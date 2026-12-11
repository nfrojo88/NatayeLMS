<?php

namespace App\Domains\Audit\Concerns;

use App\Domains\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Records created / updated / deleted events in audit_logs.
 *
 * Hidden attributes and timestamps are never written. A model can list more
 * attributes to skip in a $auditExclude property.
 *
 * @mixin Model
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            app(AuditLogger::class)->record(
                static::auditAction($model, 'created'),
                $model,
                null,
                static::auditValues($model, $model->getAttributes()),
            );
        });

        static::updated(function (Model $model): void {
            $changed = static::auditValues($model, $model->getChanges());

            if ($changed === []) {
                return;
            }

            $old = array_intersect_key($model->getRawOriginal(), $changed);

            app(AuditLogger::class)->record(
                static::auditAction($model, 'updated'),
                $model,
                static::auditValues($model, $old),
                $changed,
            );
        });

        static::deleted(function (Model $model): void {
            app(AuditLogger::class)->record(
                static::auditAction($model, 'deleted'),
                $model,
                static::auditValues($model, $model->getAttributes()),
            );
        });
    }

    private static function auditAction(Model $model, string $event): string
    {
        return $model->getTable().'.'.$event;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function auditValues(Model $model, array $values): array
    {
        $skip = array_merge(
            $model->getHidden(),
            ['created_at', 'updated_at', 'password', 'remember_token'],
            property_exists($model, 'auditExclude') ? $model->auditExclude : [],
        );

        $values = array_diff_key($values, array_flip($skip));

        return array_map(
            fn ($value) => $value instanceof \BackedEnum ? $value->value : $value,
            $values,
        );
    }
}
