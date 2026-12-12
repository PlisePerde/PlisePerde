<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Enums\AppPlatform;
use App\Models\AppDevice;
use App\Models\User;
use App\Services\Invoicing\ProviderMessageRedactor;
use App\Services\Messaging\AdminTestSend;
use App\Services\Settings\ChannelReadiness;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Throwable;

final class MessagingSettingsPage extends GroupSettingsPage
{
    private const string TEST_TEMPLATE = 'password_reset';

    private const string TEST_SMS_TEMPLATE = 'order_status';

    #[\Override]
    protected static ?string $slug = 'messaging-settings';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    #[\Override]
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->settingsForm(),
            Section::make(__('order_ops.push_check.title'))->description(__('order_ops.push_check.help'))->collapsible()->schema([
                TextEntry::make('push_devices')->label(__('order_ops.push_check.title'))->hiddenLabel()->state(static fn (): string => (string) __('order_ops.push_check.count', [
                    'ios' => AppDevice::query()->reachable()->where('platform', AppPlatform::Ios->value)->count(),
                    'android' => AppDevice::query()->reachable()->where('platform', AppPlatform::Android->value)->count(),
                ])),
            ]),
            Section::make(__('order_ops.delivery_check.title'))->description(__('order_ops.delivery_check.help'))->collapsible()->collapsed()->schema([
                TextEntry::make('dns_checklist')->label(__('order_ops.delivery_check.title'))->hiddenLabel()->listWithLineBreaks()->bulleted()->state(static fn (): array => array_values((array) __('order_ops.delivery_check.records'))),
            ]),
        ]);
    }

    /**
     * The saved account is tried by sending to the person who asks, and nobody else (CR-04).
     *
     * @return array<Action>
     */
    #[\Override]
    protected function getHeaderActions(): array
    {
        $may = static fn (): bool => self::canAccess() && Auth::user() instanceof User;

        return [
            ...parent::getHeaderActions(),
            Action::make('testEmail')->label(__('order_ops.delivery_check.email'))->color('gray')->visible($may)
                ->requiresConfirmation()->modalDescription(__('order_ops.delivery_check.saved_only'))
                ->action(fn () => $this->report(static function (User $user): string {
                    app(AdminTestSend::class)->send($user, self::TEST_TEMPLATE, app()->getLocale());

                    return (string) __('order_ops.delivery_check.email_sent', ['address' => $user->email]);
                })),
            Action::make('testSms')->label(__('order_ops.delivery_check.sms'))->color('gray')
                ->visible(static fn (): bool => $may() && app(AdminTestSend::class)->canSendSms(self::actor()))
                ->requiresConfirmation()->modalDescription(__('order_ops.delivery_check.saved_only'))
                ->action(fn () => $this->report(static function (User $user): string {
                    app(AdminTestSend::class)->sendSms($user, self::TEST_SMS_TEMPLATE, app()->getLocale());

                    return (string) __('order_ops.delivery_check.sms_sent');
                })),
            Action::make('testPush')->label(__('order_ops.push_check.action'))->color('gray')->visible($may)
                ->requiresConfirmation()->modalDescription(__('order_ops.delivery_check.saved_only'))
                ->action(function (): void {
                    abort_unless(self::canAccess(), 403);

                    try {
                        $count = app(AdminTestSend::class)->sendPush(self::actor(), app()->getLocale(), (string) __('order_ops.push_check.title_prefix'));
                        Notification::make()->success()->title(__('order_ops.push_check.sent', ['count' => $count]))->send();
                    } catch (Throwable $exception) {
                        $reason = in_array($exception->getMessage(), ['no_device', 'no_service'], true) ? $exception->getMessage() : null;

                        if ($reason === null) {
                            report($exception);
                        }

                        Notification::make()->danger()->persistent()->title(__('order_ops.delivery_check.failed'))->body($reason === null ? ProviderMessageRedactor::redact($exception->getMessage()) : __('order_ops.push_check.'.$reason))->send();
                    }
                }),
        ];
    }

    private static function actor(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    /**
     * @param  Closure(User): string  $send
     */
    private function report(Closure $send): void
    {
        abort_unless(self::canAccess(), 403);

        try {
            Notification::make()->success()->title($send(self::actor()))->send();
        } catch (Throwable $exception) {
            report($exception);
            // The provider's words may quote an address or a password, so they are masked before they are shown.
            Notification::make()->danger()->persistent()->title(__('order_ops.delivery_check.failed'))->body(ProviderMessageRedactor::redact($exception->getMessage()))->send();
        }
    }

    protected static function group(): string
    {
        return 'messaging';
    }

    #[\Override]
    protected function refusal(string $group, array $changed, array $submitted): ?string
    {
        return $group === self::group() ? app(ChannelReadiness::class)->refusal($changed, $submitted) : null;
    }

    /**
     * Two values switch a protection off in effect: equal quiet hours close the window, a daily cap of 0 stops every automatic message (CR-03).
     */
    #[\Override]
    protected function separateConfirmation(): ?string
    {
        $changed = $this->typedChanges(self::group());
        $typed = (array) ($this->data[self::group()] ?? []);
        $lines = [];

        if (array_intersect(['quiet_hours_start', 'quiet_hours_end'], $changed) !== [] && ($typed['quiet_hours_start'] ?? null) === ($typed['quiet_hours_end'] ?? false)) {
            $lines[] = (string) __('settings_flow.quiet_hours_equal');
        }

        if (in_array('daily_automated_message_cap', $changed, true) && ($typed['daily_automated_message_cap'] ?? null) !== null && $typed['daily_automated_message_cap'] !== '' && (int) $typed['daily_automated_message_cap'] === 0) {
            $lines[] = (string) __('settings_flow.daily_cap_zero');
        }

        return $lines === [] ? null : implode(' ', $lines);
    }

    /**
     * The automation timings and thresholds have no page of their own; they sit beside the channels that send the messages.
     *
     * @return list<string>
     */
    protected static function groups(): array
    {
        return ['messaging', 'automations'];
    }
}
