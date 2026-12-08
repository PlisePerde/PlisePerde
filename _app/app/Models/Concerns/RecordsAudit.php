<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\StaffRole;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes created, updated and deleted entries to the audit log for models whose changes move money, tax or reach (ADM-14, RB-004…010).
 * Only changes made by a signed-in staff member are recorded, so seeders, queued jobs and visitors' requests stay out of the log. The model
 * names its log with `const AUDIT_LOG`; secret-looking keys are redacted by {@see AuditLogger}.
 *
 * @mixin Model
 */
trait RecordsAudit
{
    protected static function bootRecordsAudit(): void
    {
        static::created(static fn (Model $model) => self::recordAudit($model, 'created', [], $model->getAttributes()));
        static::updated(static fn (Model $model) => self::recordAudit($model, 'updated', array_intersect_key($model->getOriginal(), $model->getChanges()), $model->getChanges()));
        static::deleted(static fn (Model $model) => self::recordAudit($model, 'deleted', $model->getAttributes(), []));
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    private static function recordAudit(Model $model, string $event, array $old, array $new): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User || ! $actor->hasAnyRole(StaffRole::names())) {
            return;
        }

        app(AuditLogger::class)->record(static::AUDIT_LOG, $event, class_basename($model).' '.$event, ['model' => class_basename($model), 'key' => $model->getKey(), 'old' => $old, 'new' => $new], $model);
    }
}
