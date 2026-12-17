<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Contracts\AdminLinks;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\StockAlertLevel;
use App\Mail\StaffAlertMail;
use App\Services\Messaging\AfterResponse;
use App\Services\Messaging\MessageKey;
use App\Services\Notifications\StaffAlerts;
use App\Settings\AutomationSettings;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Tells the team about a stock alert once when it opens and once more when it becomes critical (OTM-62, OTM-63): in the
 * panel's notification centre, and by e-mail when `automations.low_stock_mail_enabled` is on. A failure here never
 * undoes the alert.
 */
final readonly class LowStockNotifier
{
    private const string PERMISSION = 'ViewAny:StockAlert';

    public function __construct(private StaffAlerts $alerts, private AutomationSettings $settings) {}

    public function notify(int $alertId, string $materialCode, StockAlertLevel $level): void
    {
        try {
            $url = app(AdminLinks::class)->stockAlerts();
        } catch (Throwable $exception) {
            report($exception);

            return;
        }

        $locale = config()->string('app.locale');
        $title = (string) __('staff_alerts.low_stock.'.$level->value, ['material' => $materialCode], $locale);
        $button = (string) __('staff_alerts.open', [], $locale);

        $this->alerts->toHolders(self::PERMISSION, new StaffNotice($title, $level === StockAlertLevel::Critical ? StaffNoticeLevel::Danger : StaffNoticeLevel::Warning, actionLabel: $button, actionUrl: $url));

        if ($this->settings->low_stock_mail_enabled) {
            $this->mail($alertId, $level, $title, $url, $button);
        }
    }

    private function mail(int $alertId, StockAlertLevel $level, string $title, string $url, string $button): void
    {
        // A stock change in the panel answers first; the team's mail follows the response (ADR-0835).
        AfterResponse::run(function () use ($alertId, $level, $title, $url, $button): void {
            foreach ($this->alerts->recipientsOf(self::PERMISSION) as $user) {
                try {
                    $mailable = new StaffAlertMail($title, $url, $button);
                    Mail::to($user->email)->send(MessageKey::tag($mailable, MessageKey::of('low_stock', 'stock_alert', $alertId.'-'.$user->id, $level->value, 'mail')));
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        });
    }
}
