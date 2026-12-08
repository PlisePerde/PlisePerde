<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\SmsProvider;
use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\StaffRole;
use App\Models\User;
use App\Settings\MessagingSettings;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Watches the SMS credit (M17): every run stores the credit for the dashboard; when the carrier reports less than `messaging.sms_balance_alert_threshold`, the staff who read the
 * message log are told once a day, in the panel. Without a threshold, a carrier or a readable balance nothing happens.
 */
final readonly class SmsBalanceMonitor
{
    public function __construct(private MessagingSettings $settings, private SmsProviders $providers, private SmsBalanceSnapshot $snapshot) {}

    /**
     * @return int|null the balance when it is below the threshold and the alert went out (or was already sent today)
     */
    public function check(): ?int
    {
        $threshold = $this->settings->sms_balance_alert_threshold;
        $provider = $this->providers->active();
        $balance = $provider?->balance();

        if ($provider instanceof SmsProvider) {
            $this->snapshot->store($provider->code(), $balance);
        }

        if ($threshold === null || $balance === null || $balance >= $threshold) {
            return null;
        }

        if (Cache::add('sms-balance-alert:'.now()->toDateString(), true, now()->endOfDay())) {
            $this->alert($balance, $threshold);
        }

        return $balance;
    }

    private function alert(int $balance, int $threshold): void
    {
        foreach (User::query()->whereHas('roles', static fn ($roles) => $roles->whereIn('name', StaffRole::names()))->get() as $user) {
            if (! $user->can('ViewAny:MessageLog')) {
                continue;
            }

            try {
                app(StaffInbox::class)->deliver($user, new StaffNotice((string) __('admin.notifications.sms_low', ['balance' => $balance, 'threshold' => $threshold]), StaffNoticeLevel::Warning));
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
