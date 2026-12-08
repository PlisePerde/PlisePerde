<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReconciliationFindings;

use App\Actions\Reconciliation\AcknowledgeReconciliationFinding;
use App\Data\Payments\PaymentFinding;
use App\Enums\ReconciliationSeverity;
use App\Enums\ReconciliationStatus;
use App\Filament\Resources\ReconciliationFindings\Pages\ListReconciliationFindings;
use App\Filament\Schemas\EnumOptions;
use App\Models\ReconciliationFinding;
use App\Models\User;
use App\Services\Reconciliation\FindingPresentation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Review queue of the reconciliation reports at /admin/reconciliation-finding/ (MON-06, MON-07). Nothing is corrected here:
 * staff take a difference over with a reason, fix it with the module's own action, and the next report closes it.
 */
final class ReconciliationFindingResource extends Resource
{
    private const int NOTE_LENGTH = 1000;

    #[\Override]
    protected static ?string $model = ReconciliationFinding::class;

    #[\Override]
    protected static ?string $slug = 'reconciliation-finding';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    /**
     * The payment review queue has its own screen (/admin/payment-finding/); this one lists the other reports.
     *
     * @return Builder<ReconciliationFinding>
     */
    #[\Override]
    public static function getEloquentQuery(): Builder
    {
        return ReconciliationFinding::query()->whereNotIn('check_key', PaymentFinding::CHECKS);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label(__('admin_ops.reconciliation.found_at'))->dateTime()->sortable(),
                TextColumn::make('check_key')->label(__('admin_ops.reconciliation.check'))->badge()->formatStateUsing(static fn (string $state): string => self::text('checks', $state)),
                TextColumn::make('subject_key')->label(__('admin_ops.reconciliation.subject'))->searchable()
                    ->formatStateUsing(static fn (string $state): string => app(FindingPresentation::class)->subject($state)['label'])
                    ->url(static function (ReconciliationFinding $record): ?string {
                        $subject = app(FindingPresentation::class)->subject((string) $record->subject_key);

                        return FindingLinks::url($subject['target'], $subject['key']);
                    }),
                TextColumn::make('detail')->label(__('admin_ops.reconciliation.detail'))->wrap()->formatStateUsing(static fn (string $state): string => self::text('details', $state)),
                TextColumn::make('expected_value')->label(__('admin_ops.reconciliation.expected'))->placeholder('—')
                    ->formatStateUsing(static fn (mixed $state, ReconciliationFinding $record): ?string => app(FindingPresentation::class)->value((int) $state, (string) $record->detail, (string) $record->subject_key)),
                TextColumn::make('actual_value')->label(__('admin_ops.reconciliation.actual'))->placeholder('—')
                    ->formatStateUsing(static fn (mixed $state, ReconciliationFinding $record): ?string => app(FindingPresentation::class)->value((int) $state, (string) $record->detail, (string) $record->subject_key)),
                TextColumn::make('difference')->label(__('order_ops.findings_view.difference'))->placeholder('—')
                    ->state(static fn (ReconciliationFinding $record): ?string => app(FindingPresentation::class)->difference($record->expected_value === null ? null : (int) $record->expected_value, $record->actual_value === null ? null : (int) $record->actual_value, (string) $record->detail, (string) $record->subject_key)),
                TextColumn::make('severity')->label(__('admin_ops.reconciliation.severity'))->badge()->sortable(),
                TextColumn::make('status')->label(__('admin_ops.reconciliation.status'))->badge(),
                TextColumn::make('age')->label(__('order_ops.findings_view.age'))->badge()
                    ->state(static fn (ReconciliationFinding $record): ?string => $record->getAttribute('resolved_at') === null ? (string) __('order_ops.findings_view.days', ['days' => (int) $record->created_at->diffInDays(now())]) : null)
                    ->placeholder('—')->color(static fn (ReconciliationFinding $record): string => self::isOld($record) ? 'danger' : 'gray'),
                TextColumn::make('taken_by')->label(__('order_ops.findings_view.taken_by'))->placeholder('—')
                    ->state(static fn (ReconciliationFinding $record): ?string => ($id = $record->getAttribute('resolved_by_user_id')) === null ? null : User::query()->whereKey($id)->value('name')),
                TextColumn::make('resolution_note')->label(__('admin_ops.reconciliation.note'))->placeholder('—')->wrap(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('admin_ops.reconciliation.status'))->options(EnumOptions::for(ReconciliationStatus::class))->default(ReconciliationStatus::Open->value),
                SelectFilter::make('severity')->label(__('admin_ops.reconciliation.severity'))->options(EnumOptions::for(ReconciliationSeverity::class)),
                Filter::make('old')->label((string) __('order_ops.findings_view.old', ['days' => self::OLD_DAYS]))->toggle()
                    ->query(static fn (Builder $query): Builder => $query->tap(static fn (Builder $rows) => $rows->getQuery()->whereNull('resolved_at')->where('created_at', '<', now()->subDays(self::OLD_DAYS)))),
                SelectFilter::make('check_key')->label(__('admin_ops.reconciliation.check'))->options(static fn (): array => (array) trans('admin_ops.reconciliation.checks')),
            ])
            ->recordActions([self::acknowledge()])
            ->emptyStateHeading(__('admin_ops.reconciliation.empty_heading'))
            ->emptyStateDescription(__('admin_ops.reconciliation.empty_description'));
    }

    /** A difference still open after this many days is marked, taken over or not (DF-04). */
    private const int OLD_DAYS = 7;

    private static function isOld(ReconciliationFinding $record): bool
    {
        return $record->getAttribute('resolved_at') === null && $record->created_at->lt(now()->subDays(self::OLD_DAYS));
    }

    public static function getPages(): array
    {
        return ['index' => ListReconciliationFindings::route('/')];
    }

    public static function getModelLabel(): string
    {
        return __('admin_ops.reconciliation.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin_ops.reconciliation.plural');
    }

    private static function acknowledge(): Action
    {
        return Action::make('acknowledge')
            ->label(__('admin_ops.reconciliation.acknowledge'))
            ->icon(Heroicon::OutlinedHandRaised)
            ->visible(static fn (ReconciliationFinding $record): bool => $record->status === ReconciliationStatus::Open && self::canEdit($record))
            ->schema([Textarea::make('note')->label(__('admin_ops.reconciliation.acknowledge_note'))->required()->maxLength(self::NOTE_LENGTH)])
            ->action(static function (ReconciliationFinding $record, array $data, AcknowledgeReconciliationFinding $acknowledge): void {
                abort_unless(self::canEdit($record), 403);
                $user = auth()->user();
                abort_unless($user instanceof User, 403);

                $taken = $acknowledge->handle($record, $user, (string) $data['note']);

                Notification::make()->title(__($taken ? 'admin_ops.reconciliation.acknowledged' : 'admin_ops.reconciliation.already_handled'))->status($taken ? 'success' : 'warning')->send();
            });
    }

    private static function text(string $group, string $key): string
    {
        $line = 'admin_ops.reconciliation.'.$group.'.'.$key;

        return trans()->has($line) ? (string) __($line) : $key;
    }
}
