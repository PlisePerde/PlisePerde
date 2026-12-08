<?php

declare(strict_types=1);

namespace App\Filament\Resources\Zones;

use App\Exceptions\Regions\TaxRuleException;
use App\Models\ZoneTaxRule;
use App\Services\Regions\TaxRateForm;
use App\Services\Regions\VatOverview;
use App\Services\Regions\VatRateChange;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * "Change a rate" from a chosen day on (admin-regions-tax-fx.md §7). Whoever may add a rate on the zone screen may do it here.
 */
final class VatRateAction
{
    public static function make(): Action
    {
        $may = static fn (): bool => (bool) Auth::user()?->can('create', ZoneTaxRule::class);

        return Action::make('changeVatRate')->label(__('order_ops.vat_rates.change'))->color('gray')->visible($may)->modalDescription(__('order_ops.vat_rates.change_help'))
            ->schema([
                Select::make('zone_id')->label(__('order_ops.vat_rates.zone'))->options(static fn (): array => app(VatOverview::class)->zoneChoices())->required(),
                Select::make('tax_class_id')->label(__('order_ops.vat_rates.class'))->options(static fn (): array => app(VatOverview::class)->classChoices())->required(),
                TextInput::make('rate')->label(__('order_ops.vat_rates.rate'))->suffix('%')->required()
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        if (TaxRateForm::toFraction((string) $value) === null) {
                            $fail((string) __('admin.regions.rate_invalid'));
                        }
                    }),
                DatePicker::make('valid_from')->label(__('order_ops.vat_rates.from'))->required()->default(static fn (): string => now()->toDateString())->minDate(static fn (): string => now()->toDateString()),
            ])
            ->action(static function (array $data, Action $action) use ($may): void {
                abort_unless($may(), 403);
                $rate = TaxRateForm::toFraction((string) $data['rate']);
                abort_unless($rate !== null, 422);

                try {
                    app(VatRateChange::class)->from((int) $data['zone_id'], (int) $data['tax_class_id'], $rate, substr((string) $data['valid_from'], 0, 10), (int) Auth::id());
                } catch (TaxRuleException $exception) {
                    Notification::make()->danger()->title($exception->userMessage())->send();
                    $action->halt();
                }

                Notification::make()->success()->title(__('order_ops.vat_rates.saved'))->send();
            });
    }
}
