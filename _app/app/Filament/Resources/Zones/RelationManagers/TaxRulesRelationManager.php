<?php

declare(strict_types=1);

namespace App\Filament\Resources\Zones\RelationManagers;

use App\Exceptions\Regions\TaxRuleException;
use App\Exceptions\Regions\ZoneException;
use App\Filament\Schemas\MinorUnitInput;
use App\Filament\Support\RowLookup;
use App\Models\Zone;
use App\Models\ZoneTaxRule;
use App\Services\Regions\LiveZoneGuard;
use App\Services\Regions\TaxRateForm;
use App\Services\Regions\TaxRuleGuard;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * VAT rates of a zone per tax class (BLG-21). A rate something was priced with is history: only its end date may change. An
 * unused rate (TaxRuleUsage) may be corrected or withdrawn. Rates are typed as percentages and stored as numerator / denominator (BLG-28).
 */
final class TaxRulesRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'taxRules';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.regions.tax_rules');
    }

    public function form(Schema $schema): Schema
    {
        $locked = static fn (?ZoneTaxRule $record): bool => $record instanceof ZoneTaxRule;

        return $schema->components([
            Select::make('tax_class_id')->label(__('admin.regions.tax_class'))->required()->disabled($locked)->dehydrated(static fn (?ZoneTaxRule $record): bool => ! $record instanceof ZoneTaxRule)
                ->options(static fn (): array => DB::table('tax_classes')->where('is_active', true)->orderBy('code_key')->pluck('name', 'id')->all()),
            TextInput::make('tax_code')->label(__('admin.regions.tax_code'))->required()->default('vat')->maxLength(32)->disabled($locked)->dehydrated(static fn (?ZoneTaxRule $record): bool => ! $record instanceof ZoneTaxRule),
            TextInput::make('rate')->label(__('admin.regions.rate'))->required()->suffix('%')->disabled($locked)->dehydrated(static fn (?ZoneTaxRule $record): bool => ! $record instanceof ZoneTaxRule)
                ->live(onBlur: true)
                ->helperText(static fn (mixed $state): ?string => self::example((string) $state))
                ->formatStateUsing(static fn (mixed $state, ?ZoneTaxRule $record): ?string => $record instanceof ZoneTaxRule ? TaxRateForm::toPercent($record->rate_numerator, $record->rate_denominator) : null)
                ->rule(static fn (): Closure => self::rateRule()),
            DatePicker::make('valid_from')->label(__('admin.regions.valid_from'))->required()->disabled($locked)->dehydrated(static fn (?ZoneTaxRule $record): bool => ! $record instanceof ZoneTaxRule),
            DatePicker::make('valid_until')->label(__('admin.regions.valid_until'))->after('valid_from'),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.tax_rule.one'))
            ->pluralModelLabel((string) __('model_labels.relation.tax_rule.many'))
            ->recordTitleAttribute('tax_code')
            ->columns([
                TextColumn::make('tax_class_id')->label(__('admin.regions.tax_class'))->formatStateUsing(static fn (ZoneTaxRule $record): string => (string) $record->getAttribute('tax_class_name')),
                TextColumn::make('tax_code')->label(__('admin.regions.tax_code'))->badge(),
                TextColumn::make('rate_numerator')->label(__('admin.regions.rate'))->state(static fn (ZoneTaxRule $record): string => '%'.TaxRateForm::toPercent($record->rate_numerator, $record->rate_denominator)),
                TextColumn::make('valid_from')->label(__('admin.regions.valid_from'))->date(),
                TextColumn::make('valid_until')->label(__('admin.regions.valid_until'))->date()->placeholder('—'),
                TextColumn::make('state')->label(__('order_ops.zone_tax.state'))->badge()->state(static fn (ZoneTaxRule $record): string => self::stateOf($record))
                    ->formatStateUsing(static fn (string $state): string => (string) __('order_ops.zone_tax.states.'.$state))
                    ->color(static fn (string $state): string => match ($state) {
                        'current' => 'success', 'upcoming' => 'info', default => 'gray',
                    }),
                TextColumn::make('entered_by')->label(__('order_ops.zone_tax.entered_by'))->placeholder('—')->state(static fn (ZoneTaxRule $record): ?string => ($name = $record->getAttribute('entered_by_name')) === null ? null : (string) $name),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect(['tax_class_name' => RowLookup::value('tax_classes', 'name', 'zone_tax_rules', 'tax_class_id'), 'entered_by_name' => RowLookup::value('users', 'name', 'zone_tax_rules', 'created_by_user_id')]))
            ->defaultSort('valid_from', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->mutateDataUsing(fn (array $data): array => $this->withFraction($data))
                    ->before(fn (CreateAction $action, array $data) => $this->guard($action, $this->withFraction($data), null)),
            ])
            ->recordActions([
                $this->correctRate(),
                DeleteAction::make()->label(__('tax_guards.withdraw'))->modalHeading(__('tax_guards.withdraw'))->modalDescription(__('tax_guards.withdraw_help'))
                    // Withdrawing the only current rate of a live zone would leave it without VAT; such a rate is corrected instead.
                    ->before(fn (DeleteAction $action, ZoneTaxRule $record) => $this->guardCoverage($action, $record, now()->toDateString(), $record->valid_from->toDateString() <= now()->toDateString())),
                EditAction::make()->before(function (EditAction $action, array $data, ZoneTaxRule $record): void {
                    $this->guardCoverage($action, $record, $data['valid_until'] ?? null);
                    $this->guard($action, ['zone_id' => $record->zone_id, 'tax_class_id' => $record->tax_class_id, 'tax_code' => $record->tax_code, 'valid_from' => $record->valid_from->toDateString(), 'valid_until' => $data['valid_until'] ?? null], $record->id);
                }),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withFraction(array $data): array
    {
        if (isset($data['rate_numerator'])) {
            return $data;
        }

        $fraction = TaxRateForm::toFraction((string) ($data['rate'] ?? ''));
        $zone = $this->getOwnerRecord();
        abort_unless($fraction !== null && $zone instanceof Zone, 422);

        $data['zone_id'] = $zone->id;
        $data['rate_numerator'] = $fraction['numerator'];
        $data['rate_denominator'] = $fraction['denominator'];
        $data['created_by_user_id'] = Auth::id();
        unset($data['rate']);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function guard(CreateAction|EditAction $action, array $data, ?int $ignoreId): void
    {
        try {
            app(TaxRuleGuard::class)->assertNoOverlap((int) $data['zone_id'], (int) $data['tax_class_id'], (string) $data['tax_code'], (string) $data['valid_from'], isset($data['valid_until']) ? (string) $data['valid_until'] : null, $ignoreId);
        } catch (TaxRuleException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();
            $action->halt();
        }
    }

    private static function rateRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (TaxRateForm::toFraction((string) $value) === null) {
                $fail((string) __('admin.regions.rate_invalid'));
            }
        };
    }

    /** A rate ends on its end date: that day the next one already counts. */
    public static function stateOf(ZoneTaxRule $rule): string
    {
        $today = now()->toDateString();

        return match (true) {
            $rule->valid_from->toDateString() > $today => 'upcoming',
            $rule->valid_until !== null && $rule->valid_until->toDateString() <= $today => 'ended',
            default => 'current',
        };
    }

    /**
     * What the typed rate does to a round net amount, so a slipped digit is seen before the rate is saved.
     */
    private static function example(string $rate): ?string
    {
        $fraction = TaxRateForm::toFraction($rate);

        if ($fraction === null) {
            return null;
        }

        $net = 100_00;
        $tax = intdiv($net * $fraction['numerator'] * 2 + $fraction['denominator'], $fraction['denominator'] * 2);

        return (string) __('tax_guards.example', ['net' => MinorUnitInput::format($net), 'tax' => MinorUnitInput::format($tax), 'total' => MinorUnitInput::format($net + $tax)]);
    }

    private function correctRate(): Action
    {
        return Action::make('correctRate')
            ->label(__('tax_guards.correct'))
            ->color('warning')
            ->visible(static fn (ZoneTaxRule $record): bool => (bool) Auth::user()?->can('delete', $record))
            ->modalDescription(__('tax_guards.correct_help'))
            ->schema([
                TextInput::make('rate')->label(__('admin.regions.rate'))->required()->suffix('%')->live(onBlur: true)
                    ->helperText(static fn (mixed $state): ?string => self::example((string) $state))
                    ->rule(static fn (): Closure => self::rateRule()),
            ])
            ->action(static function (ZoneTaxRule $record, array $data): void {
                abort_unless((bool) Auth::user()?->can('delete', $record), 403);
                $fraction = TaxRateForm::toFraction((string) $data['rate']);
                abort_unless($fraction !== null, 422);

                $record->update(['rate_numerator' => $fraction['numerator'], 'rate_denominator' => $fraction['denominator']]);
                Notification::make()->title(__('tax_guards.corrected'))->success()->send();
            });
    }

    private function guardCoverage(EditAction|DeleteAction $action, ZoneTaxRule $rule, mixed $validUntil, bool $applies = true): void
    {
        if (! $applies) {
            return;
        }

        $zone = $this->getOwnerRecord();
        abort_unless($zone instanceof Zone, 422);

        try {
            app(LiveZoneGuard::class)->assertRateMayEnd($zone, $rule, $validUntil === null || $validUntil === '' ? null : (string) $validUntil);
        } catch (ZoneException) {
            Notification::make()->title((string) __('admin.regions.blockers.rate_gap'))->danger()->send();
            $action->halt();
        }
    }
}
