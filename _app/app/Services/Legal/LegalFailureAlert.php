<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Tells the administrators that a contract could not be filled (YSL-22) or its PDF copy could not be produced
 * (legal-pages.md edge cases). The same problem is reported once per quiet period, and it carries no customer data.
 */
final readonly class LegalFailureAlert
{
    public function __construct(private StaffInbox $inbox) {}

    public function contractNotFilled(string $detail): void
    {
        $this->send('contract_not_filled', ['detail' => $detail], 'fill:'.hash('sha256', $detail));
    }

    public function copyFailed(string $orderNumber): void
    {
        $this->send('copy_failed', ['order' => $orderNumber], 'copy:'.$orderNumber);
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function send(string $key, array $replace, string $dedupe): void
    {
        try {
            if (! Cache::add('legal-alert:'.$dedupe, true, config()->integer('legal.alert_quiet_seconds'))) {
                return;
            }

            $locale = config()->string('app.locale');
            $notice = new StaffNotice((string) __('legal_alerts.'.$key.'.title', $replace, $locale), StaffNoticeLevel::Danger, (string) __('legal_alerts.'.$key.'.body', $replace, $locale));
            $admins = User::query()->whereHas('roles', static fn (Builder $roles): Builder => $roles->whereIn('name', config()->array('ops_alert.recipient_roles')))
                ->where('status', config()->string('ops_alert.recipient_status'))->get();

            foreach ($admins as $admin) {
                $this->inbox->deliver($admin, $notice);
            }
        } catch (Throwable $exception) {
            // An alert that cannot be delivered must not change what the customer or the queue sees.
            report($exception);
        }
    }
}
