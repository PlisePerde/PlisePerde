<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\Relation;
use LogicException;
use Spatie\Activitylog\Models\Activity as BaseActivity;

/**
 * Audit entry addressed by public_id in admin URLs (ADM-03). An entry is written once: no application code can change or
 * delete one (SEC-71, GVN-14). Only the retention task removes old ordinary entries, with a query (RetainingCleanActivityLog).
 * An entry about a model that no longer exists reads as an entry about a deleted record, never as an error.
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

        if ($key === 'subject_type' && is_string($value) && $value !== '' && ! $this->subjectClassExists($value)) {
            // The relation then answers "no record", as for a deleted one; recordedSubjectType() still names what was audited.
            return null;
        }

        return $key === 'causer_type' && $value === self::LEGACY_USER_CAUSER ? User::class : $value;
    }

    /**
     * The subject type as it was written to the audit row, also when its model was removed from the application later
     * (the price table, ADR-0796): the screens still say what kind of record the entry was about.
     */
    public function recordedSubjectType(): ?string
    {
        $type = $this->getRawOriginal('subject_type');

        return is_string($type) && $type !== '' ? $type : null;
    }

    private function subjectClassExists(string $type): bool
    {
        return class_exists(Relation::getMorphedModel($type) ?? $type);
    }

    protected static function booted(): void
    {
        self::updating(static fn (): never => throw new LogicException('Audit entries cannot be changed.'));
        self::deleting(static fn (): never => throw new LogicException('Audit entries cannot be deleted.'));
    }
}
