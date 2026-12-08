<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use LogicException;

/**
 * Generates the upper-case ULID public_id on creation (DBC-19); the internal id never leaves the system (DBC-20).
 */
trait HasPublicId
{
    protected static function bootHasPublicId(): void
    {
        static::creating(static function (Model $model): void {
            if ($model->getAttribute('public_id') === null) {
                $model->setAttribute('public_id', Str::upper((string) Str::ulid()));
            }
        });

        static::updating(static function (Model $model): void {
            if ($model->isDirty('public_id') && $model->getOriginal('public_id') !== null) {
                throw new LogicException($model::class.' keeps its public_id for life (DBC-19).');
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * The record behind a public id taken from an address or a form, in any letter case.
     */
    public static function findByPublicId(string $publicId): ?static
    {
        return static::query()->where('public_id', Str::upper($publicId))->first();
    }
}
