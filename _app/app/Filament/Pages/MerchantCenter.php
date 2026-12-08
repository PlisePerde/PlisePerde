<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Support\MerchantIssueTable;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\ShopClock;
use App\Services\Merchant\MerchantApiDriver;
use App\Services\Merchant\MerchantFeeds;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * Google Merchant Center feeds: where each country feed is, when it was written, which products were left out and why
 * (docs/06-panels/blueprints/admin-merchant-center.md). Needs the integrations settings permission, checked again in the action.
 */
final class MerchantCenter extends Page implements HasTable
{
    use InteractsWithTable;

    private const string PERMISSION = 'manage_settings_integrations';

    #[\Override]
    protected static ?string $slug = 'merchant-center';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can(self::PERMISSION);
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.merchant.title');
    }

    public function getTitle(): string
    {
        return __('admin.merchant.title');
    }

    public static function getNavigationBadge(): ?string
    {
        $troubled = self::canAccess() ? app(MerchantFeeds::class)->troubled() : 0;

        return $troubled === 0 ? null : (string) $troubled;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public function table(Table $table): Table
    {
        return MerchantIssueTable::make($table);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make(__('admin.merchant.disabled'))->warning()->visible(fn (): bool => ! $this->enabled()),
            ...array_map($this->feedSection(...), $this->feeds()),
            EmbeddedTable::make(),
            Callout::make(__('admin.merchant.disapproved_heading'))->description(__('admin.merchant.disapproved_body'))->info(),
        ]);
    }

    /**
     * @param  array{key: string, country: string, locale: string, currency: string, url: string, state: string, generated_at: string|null, rows: int, seconds: float|null, excluded: list<array{product: string, reason: string}>, warnings: list<array{product: string, reason: string}>, error: array{at: string, message: string}|null, history: list<array{at: string, message: string}>, running: bool, api: array{sent_at: string, sent: int, removed: int, failed: int, errors: list<array{offer: string, message: string}>}|null}  $feed
     */
    private function feedSection(array $feed): Section
    {
        $key = $feed['key'];
        $api = $feed['api'];
        $failures = app(MerchantApiDriver::class)->failures($key);

        return Section::make($feed['country'].' · '.$feed['locale'].' · '.$feed['currency'])->columns(['default' => 1, 'md' => 3])->schema([
            Callout::make(__('admin.merchant.last_error'))->danger()->columnSpanFull()->visible($feed['error'] !== null)
                ->description($feed['error'] === null ? null : app(ShopClock::class)->panelDateTime($feed['error']['at']).' — '.$feed['error']['message']),
            RepeatableEntry::make('error_history_'.$key)->label(__('admin.merchant.error_history'))->columnSpanFull()->visible($feed['history'] !== [])
                ->state(array_map(static fn (array $error): array => ['at' => app(ShopClock::class)->panelDateTime($error['at']), 'message' => $error['message']], $feed['history']))
                ->table([TableColumn::make(__('admin_tables.merchant.when')), TableColumn::make(__('admin_tables.merchant.message'))])
                ->schema([TextEntry::make('at'), TextEntry::make('message')]),
            // Asks again only while a refresh is waiting or running.
            Callout::make(__('admin.merchant.running'))->info()->columnSpanFull()->visible($feed['running'])->extraAttributes(['wire:poll.5s' => '']),
            TextEntry::make('state_'.$key)->label(__('admin.merchant.state'))->state(__(in_array($feed['state'], ['current', 'late', 'failed'], true) ? 'order_ops.merchant.states.'.$feed['state'] : 'seo_extra.states.'.$feed['state']))->badge()
                ->color(match ($feed['state']) {
                    'current' => 'success', 'late' => 'warning', 'failed' => 'danger', default => 'gray',
                }),
            TextEntry::make('generated_at_'.$key)->label(__('admin.merchant.generated_at'))->state($feed['generated_at'] === null ? '—' : app(ShopClock::class)->panelDateTime($feed['generated_at'])),
            TextEntry::make('rows_'.$key)->label(__('admin.merchant.rows'))->state($feed['rows']),
            TextEntry::make('excluded_count_'.$key)->label(__('panel_columns.merchant_excluded_count'))->state(count($feed['excluded'])),
            TextEntry::make('seconds_'.$key)->label(__('panel_columns.merchant_seconds'))->state($feed['seconds'] === null ? '—' : __('panel_columns.merchant_seconds_value', ['seconds' => $feed['seconds']])),
            TextEntry::make('url_'.$key)->label(__('admin.merchant.url'))->state($feed['url'])->url($feed['url'])->copyable(),
            Section::make(__('seo_extra.api.title'))->compact()->columnSpanFull()->visible($api !== null)->schema($api === null ? [] : [
                TextEntry::make('api_summary_'.$key)->hiddenLabel()->state(__('seo_extra.api.summary', ['time' => app(ShopClock::class)->panelDateTime($api['sent_at']), 'sent' => $api['sent'], 'removed' => $api['removed'], 'failed' => $api['failed']])),
                // A refused product stays unsent and listed until it is accepted, changed or leaves the feed; the wait before each new try grows (ADR-0692).
                RepeatableEntry::make('api_errors_'.$key)->label(__('seo_extra.api.errors'))->visible($failures !== [])->state(array_map(static fn (array $failure): array => [
                    'offer' => $failure['offer'], 'message' => $failure['message'], 'attempts' => $failure['attempts'],
                    'since' => app(ShopClock::class)->panelDateTime($failure['first_failed_at']), 'next' => app(ShopClock::class)->panelDateTime($failure['next_retry_at']),
                ], $failures))
                    ->table([TableColumn::make(__('admin_tables.merchant.offer')), TableColumn::make(__('admin_tables.merchant.message')), TableColumn::make(__('admin_tables.merchant.attempts')), TableColumn::make(__('admin_tables.merchant.since')), TableColumn::make(__('admin_tables.merchant.next_try'))])
                    ->schema([TextEntry::make('offer'), TextEntry::make('message'), TextEntry::make('attempts'), TextEntry::make('since'), TextEntry::make('next')]),
            ]),
            TextEntry::make('excluded_'.$key)->columnSpanFull()->label(__('admin.merchant.excluded'))->visible($feed['excluded'] !== [])->state(MerchantIssueTable::summary($feed['excluded'], 'excluded'))->listWithLineBreaks(),
            TextEntry::make('warnings_'.$key)->columnSpanFull()->label(__('admin.merchant.warnings'))->visible($feed['warnings'] !== [])->state(MerchantIssueTable::summary($feed['warnings'], 'warning'))->listWithLineBreaks(),
        ]);
    }

    /**
     * @return list<array{key: string, country: string, locale: string, currency: string, url: string, state: string, generated_at: string|null, rows: int, seconds: float|null, excluded: list<array{product: string, reason: string}>, warnings: list<array{product: string, reason: string}>, error: array{at: string, message: string}|null, history: list<array{at: string, message: string}>, running: bool, api: array{sent_at: string, sent: int, removed: int, failed: int, errors: list<array{offer: string, message: string}>}|null}>
     */
    public function feeds(): array
    {
        abort_unless(self::canAccess(), 403);
        $service = app(MerchantFeeds::class);
        $rows = [];

        foreach ($service->definitions() as $key => $feed) {
            $status = $service->status($key);
            $skip = $service->skipReason($feed);
            $rows[] = [
                'key' => $key, 'country' => $feed->country, 'locale' => $feed->locale, 'currency' => $feed->currency,
                'url' => route('merchant.feed', ['key' => $key]),
                'state' => $skip ?? $service->freshness($feed) ?? 'not_generated',
                'generated_at' => $status['generated_at'] ?? null, 'rows' => $status['rows'] ?? 0, 'seconds' => $status['seconds'] ?? null, 'excluded' => $status['excluded'] ?? [], 'warnings' => $status['warnings'] ?? [], 'error' => $service->lastError($key), 'history' => $service->errorHistory($key), 'running' => $service->isQueued($key), 'api' => app(MerchantApiDriver::class)->status($key),
            ];
        }

        return $rows;
    }

    public function running(): bool
    {
        $service = app(MerchantFeeds::class);

        return array_any(array_keys($service->definitions()), $service->isQueued(...));
    }

    public function enabled(): bool
    {
        return app(MerchantFeeds::class)->isEnabled();
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('openGoogle')->label(__('order_ops.merchant.open_google'))->color('gray')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->visible(static fn (): bool => self::canAccess())->url(config()->string('merchant.console_url'), shouldOpenInNewTab: true),
            Action::make('refresh')->label(__('admin.merchant.refresh'))->disabled(fn (): bool => ! $this->enabled() || $this->running())->action(function (): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::canAccess(), 403);
                app(MerchantFeeds::class)->queue(0);
                app(AuditLogger::class)->record('merchant', 'refresh_requested', 'Merchant feed refresh requested', [], null, $actor);

                Notification::make()->success()->title(__('admin.merchant.queued'))->send();
            }),
        ];
    }
}
