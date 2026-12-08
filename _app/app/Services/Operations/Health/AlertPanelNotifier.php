<?php

declare(strict_types=1);

namespace App\Services\Operations\Health;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Services\Operations\AlertRecipients;
use Throwable;

/**
 * The panel half of the routing (P2 and P3): one Turkish notice per admin that names the affected measurements; the English
 * diagnostic text stays in the mail and the log.
 */
final readonly class AlertPanelNotifier
{
    public function __construct(private AlertRecipients $recipients, private StaffInbox $inbox) {}

    /**
     * @param  list<HealthFinding>  $findings  of one severity
     */
    public function notify(array $findings): void
    {
        if ($findings === []) {
            return;
        }

        $labels = array_values(array_unique(array_map(fn (HealthFinding $finding): string => $this->label($finding->code), $findings)));
        $level = $findings[0]->severity === HealthFinding::P3 ? StaffNoticeLevel::Info : StaffNoticeLevel::Warning;
        $notice = new StaffNotice(
            trans()->string('admin_ops.alert.title', ['severity' => $findings[0]->severity], config()->string('app.locale')),
            $level,
            implode(', ', $labels),
        );

        foreach ($this->recipients->users() as $user) {
            try {
                $this->inbox->deliver($user, $notice);
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    private function label(string $code): string
    {
        $key = 'admin_ops.alert.metrics.'.$code;
        $label = trans()->get($key, [], config()->string('app.locale'));

        return is_string($label) && $label !== $key ? $label : $code;
    }
}
