<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use LogicException;
use Spatie\Activitylog\Models\Activity as BaseActivity;

/**
 * Audit entry addressed by public_id in admin URLs (ADM-03). An entry is written once: no application code can change or
 * delete one (SEC-71, GVN-14). Only the retention task removes old ordinary entries, with a query (RetainingCleanActivityLog).
 *
 * @property string $public_id
 */
#[Fillable(['log_name', 'description', 'subject_type', 'subject_id', 'event', 'causer_type', 'causer_id', 'attribute_changes', 'properties'])]
final class Activity extends BaseActivity
{
    use HasPublicId;

    private const string LEGACY_USER_CAUSER = 'user';

    /**
     * Older service and return history rows hold the short causer name "user", and an audit row can never be rewritten
     * (SEC-71); the relation reads the model class instead so the log screen never meets a class that does not exist.
     */
    protected function getAttributeFromArray($key): mixed
    {
        $value = parent::getAttributeFromArray($key);

        return $key === 'causer_type' && $value === self::LEGACY_USER_CAUSER ? User::class : $value;
    }

    protected static function booted(): void
    {
        self::updating(static fn (): never => throw new LogicException('Audit entries cannot be changed.'));
        self::deleting(static fn (): never => throw new LogicException('Audit entries cannot be deleted.'));
    }
}
