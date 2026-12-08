<?php

declare(strict_types=1);

namespace App\Filament\Resources\FxRates\Pages;

use App\Exceptions\Regions\FxRateException;
use App\Filament\Concerns\ShowsMenuTabs;
use App\Filament\Resources\FxRates\FxRateResource;
use App\Filament\Resources\FxRates\Widgets\CurrentFxRatesWidget;
use App\Models\User;
use App\Services\Localization\ShopClock;
use App\Services\Regions\BaseCurrency;
use App\Services\Regions\ManualFxRate;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;

final class ListFxRates extends ListRecords
{
    use ShowsMenuTabs;

    #[\Override]
    protected static string $resource = FxRateResource::class;

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [CurrentFxRatesWidget::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manualRate')
                ->label(__('admin.regions.manual_rate'))
                ->visible(static fn (): bool => Auth::user() instanceof User && Auth::user()->can('Update:FxRate'))
                ->schema([
                    Select::make('currency')->label(__('admin.regions.currency'))->required()->live()->options(static fn (): array => DB::table('zones')->where('is_active', true)->where('currency_code', '!=', app(BaseCurrency::class)->code())->orderBy('currency_code')->pluck('currency_code', 'currency_code')->all()),
                    TextInput::make('rate')->label(__('admin.regions.manual_rate_value', ['currency' => app(BaseCurrency::class)->code()]))->required()->helperText(__('admin.regions.manual_rate_hint'))->live(onBlur: true)
                        ->rule(static fn (): \Closure => static function (string $attribute, mixed $value, \Closure $fail): void {
                            if (ManualFxRate::toMillionths((string) $value) === null) {
                                $fail((string) __('admin.regions.rate_invalid'));
                            }
                        }),
                    TextEntry::make('comparison')->label(__('fx_manual.comparison'))
                        ->visible(static fn (Get $get): bool => self::comparison($get) !== null)
                        ->state(static fn (Get $get): ?string => self::comparisonText($get))
                        ->color(static fn (Get $get): ?string => (self::comparison($get)['needs_confirmation'] ?? false) ? 'danger' : null),
                    Checkbox::make('confirm_large_change')->label(__('fx_manual.confirm'))
                        ->visible(static fn (Get $get): bool => self::comparison($get)['needs_confirmation'] ?? false)
                        ->accepted(),
                    DatePicker::make('rate_date')->label(__('admin.regions.rate_date'))->required()->default(now())->live()
                        ->helperText(static function (Get $get): ?string {
                            $currency = (string) $get('currency');
                            $newer = $currency === '' || blank($get('rate_date')) ? null : app(ManualFxRate::class)->newerDateThan($currency, substr((string) $get('rate_date'), 0, 10));

                            return $newer === null ? null : (string) __('fx_manual.not_used', ['date' => app(ShopClock::class)->displayDate($newer)]);
                        }),
                ])
                ->action(function (array $data): void {
                    $user = Auth::user();
                    abort_unless($user instanceof User && $user->can('Update:FxRate'), 403);

                    try {
                        app(ManualFxRate::class)->record($user, (string) $data['currency'], (string) $data['rate'], (string) $data['rate_date'], (bool) ($data['confirm_large_change'] ?? false));
                    } catch (FxRateException $exception) {
                        Notification::make()->title($exception->userMessage())->danger()->send();

                        return;
                    }

                    Notification::make()->title(__('admin.regions.manual_rate_saved'))->success()->send();
                }),
        ];
    }

    /**
     * @return array{previous: int, change_basis_points: int, needs_confirmation: bool}|null
     */
    private static function comparison(Get $get): ?array
    {
        $millionths = ManualFxRate::toMillionths((string) $get('rate'));
        $currency = (string) $get('currency');

        return $millionths === null || $currency === '' ? null : app(ManualFxRate::class)->compare($currency, $millionths);
    }

    private static function comparisonText(Get $get): ?string
    {
        $comparison = self::comparison($get);

        if ($comparison === null) {
            return null;
        }

        $number = static fn (float $value, int $precision): string => (string) Number::format($value, maxPrecision: $precision, locale: app()->getLocale());

        return (string) __('fx_manual.change', [
            'previous' => $number($comparison['previous'] / 1_000_000, 6),
            'currency' => app(BaseCurrency::class)->code(),
            'percent' => $number($comparison['change_basis_points'] / 100, 2),
        ]);
    }
}
