<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Settings\MessagingSettingsPage;
use App\Filament\Support\AutomationRunsAction;
use App\Models\User;
use App\Services\Automations\AutomationHistory;
use App\Services\Automations\AutomationRegistry;
use App\Services\Automations\BackInStockVisibility;
use App\Services\Localization\Locales;
use App\Services\Messaging\AdminTestSend;
use App\Services\Operations\SchedulerHeartbeat;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * The automation cards at /admin/automation/ (docs/06-panels/blueprints/admin-automation.md, OTM-01): switch on and off, the last 30
 * days of results, and a test send to the admin's own address. The kind of every automation is fixed in code (BLD-30).
 */
final class Automations extends Page implements HasTable
{
    use InteractsWithTable;

    private const string SETTINGS_TAB = 'automations';

    /** Cards that send an SMS, with the text of their test. */
    private const array SMS_TESTS = ['abandoned_cart' => 'abandoned_cart', 'bank_transfer_reminder' => 'bank_transfer_reminder'];

    #[\Override]
    protected static ?string $slug = 'automation';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    #[\Override]
    protected string $view = 'filament.pages.automations';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('ViewAny:Automation');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin_automation.title');
    }

    public function getTitle(): string
    {
        return __('admin_automation.title');
    }

    /**
     * OTM-26: a switched-on automation whose buttons are closed in some places gets a warning naming those places.
     */
    public function getSubheading(): ?string
    {
        $hidden = app(BackInStockVisibility::class)->mismatch();
        $warnings = array_filter([
            // Nothing here runs without the scheduler (the same heartbeat the health report reads).
            app(SchedulerHeartbeat::class)->isStale() ? (string) __('order_ops.automation.scheduler_stale') : null,
            $hidden === [] ? null : (string) __('admin_automation.back_in_stock_mismatch', ['areas' => implode(', ', array_map(static fn (string $area): string => (string) __('admin_automation.areas.'.$area), $hidden))]),
        ]);

        return $warnings === [] ? null : implode(' ', $warnings);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(static function (): array {
                $registry = app(AutomationRegistry::class);

                return collect($registry->all())->map(static function ($automation, string $key) use ($registry): array {
                    $stats = $registry->stats($automation);
                    $history = app(AutomationHistory::class);

                    return [
                        'key' => $key,
                        'name' => (string) __('admin_automation.name.'.$key),
                        'kind' => $automation->kind(),
                        'channels' => implode(', ', array_map(static fn (string $channel): string => (string) __('admin_automation.ch.'.$channel), $automation->channels())),
                        'enabled' => $registry->isOn($automation),
                        'sent' => $stats['sent'] ?? null,
                        'skipped' => $stats['skipped'] ?? null,
                        'failed' => $stats['failed'] ?? null,
                        'last_run' => $history->lastRun($automation),
                        'timing' => $history->timing($key),
                        'can_test' => $automation->templateKey() !== null,
                    ];
                })->all();
            })
            ->columns([
                TextColumn::make('name')->label(__('admin_automation.automation'))->description(static fn (array $record): ?string => $record['timing']),
                TextColumn::make('kind')->label(__('admin_automation.kind'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin_automation.kinds.'.$state)),
                TextColumn::make('channels')->label(__('admin_automation.channels')),
                IconColumn::make('enabled')->label(__('admin_automation.status'))->boolean(),
                TextColumn::make('sent')->label(__('order_ops.automation.sent', ['days' => AutomationRegistry::STATS_DAYS]))->placeholder(__('order_ops.automation.not_measured')),
                TextColumn::make('skipped')->label(__('order_ops.automation.skipped'))->placeholder('—'),
                TextColumn::make('failed')->label(__('order_ops.automation.failed'))->badge()->color(static fn (mixed $state): string => (int) $state > 0 ? 'danger' : 'gray')->placeholder('—'),
                TextColumn::make('last_run')->label(__('order_ops.automation.last_run'))->placeholder(__('order_ops.automation.never')),
            ])
            ->recordActions([
                AutomationRunsAction::make(),
                Action::make('cartReport')
                    ->label(__('order_ops.automation.report'))
                    ->icon(Heroicon::OutlinedChartBar)
                    ->color('gray')
                    ->visible(static fn (array $record): bool => $record['key'] === 'abandoned_cart' && AbandonedCartReport::canAccess())
                    ->url(static fn (): string => AbandonedCartReport::getUrl()),
                Action::make('settings')
                    ->label(__('notification_followups.settings'))
                    ->icon(Heroicon::OutlinedCog6Tooth)
                    ->color('gray')
                    ->visible(static fn (): bool => MessagingSettingsPage::canAccess())
                    ->url(static fn (): string => MessagingSettingsPage::getUrl().'?tab=settings-'.self::SETTINGS_TAB),
                Action::make('switch')
                    ->label(static fn (array $record): string => (string) __($record['enabled'] ? 'admin_automation.switch_off' : 'admin_automation.switch_on'))
                    ->icon(Heroicon::OutlinedPower)
                    ->authorize(static fn (): bool => self::canUpdate())
                    ->requiresConfirmation()
                    ->modalDescription(static function (array $record): ?string {
                        if (! $record['enabled']) {
                            return null;
                        }

                        $waiting = app(AutomationHistory::class)->waiting(app(AutomationRegistry::class)->find((string) $record['key']));

                        return (string) __('order_ops.automation.switch_off_effect', ['count' => $waiting]);
                    })
                    ->action(static function (array $record): void {
                        abort_unless(self::canUpdate(), 403);

                        $registry = app(AutomationRegistry::class);
                        $on = ! $record['enabled'];
                        $registry->switchTo($registry->find((string) $record['key']), $on);
                        Notification::make()->title(__($on ? 'admin_automation.switched_on' : 'admin_automation.switched_off'))->success()->send();
                    }),
                Action::make('sendTest')
                    ->label(__('admin_automation.send_test'))
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->visible(static fn (array $record): bool => $record['can_test'])
                    ->authorize(static fn (): bool => self::canSendTest())
                    ->requiresConfirmation()
                    ->modalDescription(__('admin_automation.send_test_help'))
                    ->schema(static fn (array $record): array => [
                        Select::make('language')->label(__('admin_automation.language'))->options(static fn (): array => NotificationTemplates::languages())->default(app(Locales::class)->default()->code)->required(),
                        Toggle::make('also_sms')->label(__('notification_followups.also_sms'))->visible(static fn (): bool => self::smsTestKey((string) $record['key']) !== null),
                    ])
                    ->action(static function (array $data, array $record): void {
                        abort_unless(self::canSendTest(), 403);

                        $admin = Auth::user();
                        abort_unless($admin instanceof User, 403);

                        $templateKey = app(AutomationRegistry::class)->find((string) $record['key'])->templateKey();
                        abort_if($templateKey === null, 404);

                        $address = app(AdminTestSend::class)->send($admin, $templateKey, (string) $data['language']);
                        $smsKey = self::smsTestKey((string) $record['key']);

                        if (($data['also_sms'] ?? false) === true && $smsKey !== null) {
                            app(AdminTestSend::class)->sendSms($admin, $smsKey, (string) $data['language']);
                        }
                        Notification::make()->title(__('admin_automation.test_sent', ['address' => $address]))->success()->send();
                    }),
            ]);
    }

    /**
     * The SMS text a card can test, or null when the card sends none or the admin cannot receive one.
     */
    private static function smsTestKey(string $automationKey): ?string
    {
        $admin = Auth::user();
        $key = self::SMS_TESTS[$automationKey] ?? null;

        return $key !== null && $admin instanceof User && app(AdminTestSend::class)->canSendSms($admin) ? $key : null;
    }

    private static function canSendTest(): bool
    {
        return (bool) Auth::user()?->can('send_test_message');
    }

    private static function canUpdate(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('Update:Automation');
    }
}
