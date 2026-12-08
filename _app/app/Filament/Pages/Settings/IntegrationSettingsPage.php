<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Filament\Pages\AiContent;
use App\Filament\Pages\MerchantCenter;
use App\Filament\Resources\FailedJobs\FailedJobResource;
use App\Filament\Resources\FxRates\FxRateResource;
use App\Services\Ai\AiKeyCheck;
use App\Services\Analytics\MetaCapi\MetaCapiCheck;
use App\Services\Merchant\MerchantConnectionCheck;
use App\Services\Regions\ExchangeRateCheck;
use App\Services\Social\InstagramFeed;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Integration settings with the Instagram status card (ICR-70): connected or not, the last good read and the last failure.
 */
final class IntegrationSettingsPage extends GroupSettingsPage
{
    #[\Override]
    protected static ?string $slug = 'integration-settings';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    public function content(Schema $schema): Schema
    {
        $instagram = $this->instagramStatus();

        return $schema->components([
            $this->settingsForm(),
            Section::make(__('e_invoice.page.title'))
                ->description(__('integration_status.e_invoice_elsewhere'))
                ->visible(static fn (): bool => EInvoiceSettingsPage::canAccess())
                ->headerActions([
                    Action::make('openEInvoiceSettings')->label(__('integration_status.open_e_invoice'))->color('gray')->url(static fn (): string => EInvoiceSettingsPage::getUrl()),
                ]),
            Section::make(__('order_ops.connections.title'))->description(__('order_ops.connections.help'))->columns(['default' => 1, 'md' => 2])->schema([
                TextEntry::make('fx_last_read')->label(__('order_ops.connections.fx'))->state(static fn (): string => app(ExchangeRateCheck::class)->lastReadLine())
                    ->url(static fn (): ?string => FxRateResource::canViewAny() ? FxRateResource::getUrl('index') : null),
                TextEntry::make('merchant_link')->label(__('order_ops.connections.merchant'))->state(__('order_ops.connections.open'))
                    ->url(static fn (): ?string => MerchantCenter::canAccess() ? MerchantCenter::getUrl() : null),
                TextEntry::make('capi_link')->label(__('order_ops.connections.capi'))->state(__('order_ops.connections.open'))
                    ->url(static fn (): ?string => FailedJobResource::canViewAny() ? FailedJobResource::getUrl('index') : null),
                TextEntry::make('ai_link')->label(__('order_ops.connections.ai'))->state(__('order_ops.connections.open'))
                    ->url(static fn (): ?string => AiContent::canAccess() ? AiContent::getUrl() : null),
            ]),
            Section::make(__('integration_status.instagram.title'))->columns(['default' => 1, 'md' => 3])->schema([
                TextEntry::make('instagram_state')->label(__('integration_status.instagram.state'))->state(__('integration_status.instagram.states.'.$instagram['state']))->badge()
                    ->color($instagram['state'] === 'connected' ? 'success' : 'gray'),
                TextEntry::make('instagram_last_success')->label(__('integration_status.instagram.last_success'))->state($instagram['last_success_at'])->dateTime()->placeholder('—'),
                TextEntry::make('instagram_last_error')->label(__('integration_status.instagram.last_error'))->state($instagram['last_error_at'])->dateTime()->placeholder('—'),
            ]),
        ]);
    }

    /**
     * @return array<Action>
     */
    #[\Override]
    protected function getHeaderActions(): array
    {
        return [
            ...parent::getHeaderActions(),
            $this->connectionTest('testExchangeRates', 'test_fx', ExchangeRateCheck::class),
            $this->connectionTest('testAiKey', 'test_ai', AiKeyCheck::class),
            $this->connectionTest('testMerchant', 'test_merchant', MerchantConnectionCheck::class),
            $this->connectionTest('testMetaCapi', 'test_capi', MetaCapiCheck::class),
        ];
    }

    /**
     * A header action that runs one read-only connection check and shows its message (green when it passed, kept on screen when not).
     *
     * @param  class-string<ExchangeRateCheck|AiKeyCheck|MerchantConnectionCheck|MetaCapiCheck>  $check
     */
    private function connectionTest(string $name, string $labelKey, string $check): Action
    {
        return Action::make($name)->label(__('order_ops.connections.'.$labelKey))->color('gray')
            ->visible(static fn (): bool => self::canAccess())
            ->action(static function () use ($check): void {
                abort_unless(self::canAccess(), 403);
                $result = app($check)->test();
                $notification = Notification::make()->title($result['message']);
                ($result['ok'] ? $notification->success() : $notification->danger()->persistent())->send();
            });
    }

    protected static function group(): string
    {
        return 'integrations';
    }

    /**
     * @return array{state: string, last_success_at: ?string, last_error_at: ?string}
     */
    public function instagramStatus(): array
    {
        return app(InstagramFeed::class)->status();
    }
}
