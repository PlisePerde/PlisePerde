<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Services\Settings\PaymentMethodRules;
use App\Settings\PaymentSettings;
use BackedEnum;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

final class PaymentSettingsPage extends GroupSettingsPage
{
    #[\Override]
    protected static ?string $slug = 'payment-settings';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static function group(): string
    {
        return 'payments';
    }

    /**
     * Under the form: which methods customers see and where each provider sends its notices (CS-04). Nothing secret.
     */
    #[\Override]
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make(__('admin.payment_setup.cod_without_carrier'))->warning()->description(__('admin.payment_setup.cod_without_carrier_help'))
                ->visible(static fn (): bool => app(PaymentSettings::class)->cash_on_delivery_enabled && ! DB::table('shipping_carriers')->where('is_active', true)->where('supports_cod', true)->exists()),
            $this->settingsForm(),
            PaymentStatusSection::make(),
        ]);
    }

    #[\Override]
    protected function refusal(string $group, array $changed, array $submitted): ?string
    {
        return app(PaymentMethodRules::class)->refusal($changed, $submitted);
    }

    #[\Override]
    protected function separateConfirmation(): ?string
    {
        return app(PaymentMethodRules::class)->confirmation($this->typedChanges(self::group()), (array) ($this->data[self::group()] ?? []));
    }

    #[\Override]
    protected function noticeLines(): array
    {
        return app(PaymentMethodRules::class)->accountLines($this->typedChanges(self::group()), (array) ($this->data[self::group()] ?? []));
    }
}
