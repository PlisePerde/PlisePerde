<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Resources\ActivityLogs\Pages\ListAuditLogs;
use App\Filament\Resources\ActivityLogs\Pages\ViewAuditLog;
use App\Models\Activity as AuditEntry;
use App\Services\Audit\AuditCauserLabel;
use App\Services\Audit\AuditLabels;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Rmsramos\Activitylog\Resources\Activitylog\ActivitylogResource;
use Spatie\Activitylog\Models\Activity;

/**
 * Read-only audit log (docs/06-panels/blueprints/admin-activity-log.md). Access follows view_activity_log;
 * nobody can create, edit or delete a record (ADM-14).
 */
final class AuditLogResource extends ActivitylogResource
{
    #[\Override]
    protected static ?string $slug = 'activity-log';

    public static function getModelLabel(): string
    {
        return __('audit_log.title');
    }

    public static function getPluralModelLabel(): string
    {
        return __('audit_log.title_plural');
    }

    /**
     * The plugin would title-case this label letter by letter, which breaks Turkish letters; it is written as intended.
     */
    public static function getNavigationLabel(): string
    {
        return self::getPluralModelLabel();
    }

    /**
     * The log only grows: a cursor keeps every page equally cheap (database contract §7).
     */
    #[\Override]
    public static function table(Table $table): Table
    {
        return parent::table($table)->paginationMode(PaginationMode::Cursor)->pushFilters(AuditLogFilters::extra());
    }

    /**
     * The chosen days are the shop's days: they become a UTC range, which also uses the index (DB-01).
     */
    #[\Override]
    public static function getDateFilterComponent(): Filter
    {
        return parent::getDateFilterComponent()->query(static fn (Builder $query, array $data): Builder => AuditLogFilters::between($query, $data['created_from'] ?? null, $data['created_until'] ?? null));
    }

    /**
     * The protected maintenance account reads as the neutral system actor, and a search never matches its name (CK-029).
     */
    #[\Override]
    public static function getCauserNameColumnComponent(): TextColumn
    {
        return TextColumn::make('causer.name')
            ->label(__('activitylog::tables.columns.causer.label'))
            ->getStateUsing(static fn (Model $record): string => AuditCauserLabel::of($record instanceof Activity ? $record->causer : null) ?? '—')
            ->searchable(query: static fn (Builder $query, string $search): Builder => AuditCauserLabel::whereNameContains($query, $search));
    }

    /**
     * The detail view names the causer the same way as the list, and shows the changes as tables whose values are read in full.
     */
    #[\Override]
    public static function form(Schema $schema): Schema
    {
        $schema = parent::form($schema);

        foreach ($schema->getFlatComponents(withHidden: true) as $component) {
            if ($component instanceof TextInput && $component->getName() === 'causer_id') {
                $component->afterStateHydrated(static fn (TextInput $field, ?Model $record): TextInput => $field->state(AuditCauserLabel::of($record instanceof Activity ? $record->causer : null) ?? '-'));
            }

            // The plugin prints raw keys and the internal id; the detail names log, event and record as the list does (ADM-03).
            if ($component instanceof TextInput && $component->getName() === 'subject_type') {
                $component->afterStateHydrated(static fn (TextInput $field, ?Model $record): TextInput => $field->state($record instanceof AuditEntry && $record->recordedSubjectType() !== null ? AuditLabels::subjectType($record->recordedSubjectType()).self::publicIdSuffix($record) : '-'));
            }

            if ($component instanceof Section && $component->getHeading() === __('activitylog::forms.changes')) {
                $component->schema(static fn (?Model $record): array => AuditChangeEntries::for($record));
            }

            if ($component instanceof TextEntry && $component->getName() === 'event') {
                $component->state(static fn (?Model $record): string => AuditLabels::event($record instanceof Activity ? $record->event : null));
            }

            if ($component instanceof TextEntry && $component->getName() === 'log_name') {
                $component->state(static fn (?Model $record): string => AuditLabels::log($record instanceof Activity ? $record->log_name : null));
            }
        }

        return $schema;
    }

    public static function getLogNameColumnComponent(): TextColumn
    {
        return TextColumn::make('log_name')
            ->label(__('activitylog::tables.columns.log_name.label'))
            ->formatStateUsing(static fn (?string $state): string => AuditLabels::log($state))
            ->searchable()
            ->sortable()
            ->badge();
    }

    public static function getEventColumnComponent(): TextColumn
    {
        return TextColumn::make('event')
            ->label(__('activitylog::tables.columns.event.label'))
            ->formatStateUsing(static fn (?string $state): string => AuditLabels::event($state))
            ->badge()
            ->color(static fn (?string $state): string => match ($state) {
                'updated' => 'warning',
                'created' => 'success',
                'deleted', 'login_failed', 'lockout' => 'danger',
                'restored' => 'info',
                default => 'primary',
            })
            ->searchable()
            ->sortable();
    }

    /**
     * The plugin prints the internal id ("User # 2"); admin screens only ever show the public id (ADM-03).
     */
    public static function getSubjectTypeColumnComponent(): TextColumn
    {
        return TextColumn::make('subject_type')
            ->label(__('activitylog::tables.columns.subject_type.label'))
            ->placeholder('-')
            ->formatStateUsing(static function (?string $state, AuditEntry $record): string {
                $type = $record->recordedSubjectType();

                if ($type === null) {
                    return '-';
                }

                $subject = $record->subject;
                $label = AuditLabels::subjectType($type);

                if ($subject === null) {
                    return $label.__('activitylog::tables.columns.subject_type.deleted');
                }

                $publicId = $subject->getAttribute('public_id');
                $label = is_string($publicId) && $publicId !== '' ? $label.' # '.$publicId : $label;

                return method_exists($subject, 'trashed') && $subject->trashed()
                    ? $label.__('activitylog::tables.columns.subject_type.soft_deleted')
                    : $label;
            })
            ->url(static fn (Activity $record): ?string => AuditLogFilters::subjectUrl($record))
            ->searchable();
    }

    public static function getEventFilterComponent(): SelectFilter
    {
        return SelectFilter::make('event')
            ->label(__('activitylog::tables.filters.event.label'))
            ->options(static fn (): array => collect(self::distinctValues('event'))->map(static fn (string $event): string => AuditLabels::event($event))->all());
    }

    public static function getLogNameFilterComponent(): SelectFilter
    {
        return SelectFilter::make('log_name')
            ->label(__('activitylog::tables.filters.log_name.label'))
            ->options(static fn (): array => collect(self::distinctValues('log_name'))->map(static fn (string $log): string => AuditLabels::log($log))->all());
    }

    /** Minutes the filter choices are kept: reading them goes through the whole, ever growing log (DB-03). */
    private const int CHOICE_MINUTES = 5;

    /**
     * @param  'event'|'log_name'  $column
     * @return array<string, string> value => value
     */
    private static function distinctValues(string $column): array
    {
        return Cache::remember('audit-log:choices:'.$column, now()->addMinutes(self::CHOICE_MINUTES), static fn (): array => self::getModel()::query()->toBase()->distinct()->orderBy($column)->pluck($column, $column)->filter()->map(static fn (mixed $value): string => (string) $value)->all());
    }

    private static function publicIdSuffix(Activity $record): string
    {
        $publicId = $record->subject?->getAttribute('public_id');

        return is_string($publicId) && $publicId !== '' ? ' # '.$publicId : '';
    }

    /**
     * The plugin falls back to its own default (allow) when the model has no policy; this resource always decides itself.
     */
    public static function canAccess(): bool
    {
        return self::canViewAny();
    }

    /**
     * The properties carry IP addresses and e-mails, so reading the log also needs `view_personal_data` (RB-014).
     */
    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->can('view_activity_log') && $user->can('view_personal_data');
    }

    public static function canView(Model $record): bool
    {
        return self::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    /**
     * The plugin writes the stored values back onto the subject, which would rewrite the audited record from the audit screen (ADM-14);
     * the resource refuses it whoever asks, until the panel also hides the button (`isRestoreActionHidden(true)`).
     */
    public static function restoreActivity(int|string $key): void
    {
        abort(403);
    }

    public static function canRestoreSubjectFromSoftDelete(Activity $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogs::route('/'),
            'view' => ViewAuditLog::route('/{record}'),
        ];
    }
}
