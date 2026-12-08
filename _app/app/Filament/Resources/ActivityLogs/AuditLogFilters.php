<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Support\ShopDayRange;
use App\Models\User;
use App\Services\Audit\AuditLabels;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

/**
 * Searching the audit log by day, by who did it and by what it was done to, and the way to that record (DB-01, DB-02).
 */
final class AuditLogFilters
{
    private const int PUBLIC_ID_LENGTH = 26;

    /**
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    public static function between(Builder $query, mixed $from, mixed $until): Builder
    {
        return ShopDayRange::apply($query, 'created_at', $from, $until);
    }

    /**
     * @return list<BaseFilter>
     */
    public static function extra(): array
    {
        return [
            SelectFilter::make('causer')->label(__('order_ops.audit.causer'))->searchable()
                ->options(static fn (): array => User::query()->listable()->whereIn('id', Activity::query()->toBase()->where('causer_type', (new User)->getMorphClass())->distinct()->select('causer_id'))->orderBy('name')->pluck('name', 'public_id')->all())
                ->query(static function (Builder $query, array $data): Builder {
                    $publicId = $data['value'] ?? null;

                    if (is_string($publicId) && $publicId !== '') {
                        $query->getQuery()->where('causer_type', (new User)->getMorphClass())->where('causer_id', User::query()->listable()->where('public_id', $publicId)->value('id') ?? 0);
                    }

                    return $query;
                }),
            Filter::make('subject')
                ->schema([
                    Select::make('type')->label(__('order_ops.audit.subject_type'))
                        ->options(static fn (): array => Activity::query()->toBase()->whereNotNull('subject_type')->distinct()->pluck('subject_type', 'subject_type')->map(static fn (mixed $type): string => self::typeLabel((string) $type))->all()),
                    TextInput::make('public_id')->label(__('order_ops.audit.public_id'))->maxLength(self::PUBLIC_ID_LENGTH),
                ])
                ->query(static function (Builder $query, array $data): Builder {
                    $type = $data['type'] ?? null;

                    if (! is_string($type) || $type === '') {
                        return $query;
                    }

                    $query->getQuery()->where('subject_type', $type);
                    $publicId = trim((string) ($data['public_id'] ?? ''));
                    $class = Relation::getMorphedModel($type) ?? $type;

                    if ($publicId !== '' && is_subclass_of($class, Model::class)) {
                        $query->getQuery()->where('subject_id', DB::table((new $class)->getTable())->where('public_id', $publicId)->value((new $class)->getKeyName()) ?? 0);
                    }

                    return $query;
                }),
        ];
    }

    /**
     * The record's own screen, when it has one and this person may open it.
     */
    public static function subjectUrl(Activity $activity): ?string
    {
        $subject = $activity->subject;
        $resource = $subject instanceof Model ? Filament::getCurrentPanel()?->getModelResource($subject::class) : null;

        if ($resource === null) {
            return null;
        }

        foreach (['view' => 'canView', 'edit' => 'canEdit'] as $page => $ability) {
            if ($resource::hasPage($page) && $resource::{$ability}($subject)) {
                return $resource::getUrl($page, ['record' => $subject]);
            }
        }

        return null;
    }

    private static function typeLabel(string $type): string
    {
        return AuditLabels::subjectType($type);
    }
}
