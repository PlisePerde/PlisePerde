<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Delivery state of an outgoing message (`message_logs.status`); the delivery webhooks move it forward.
 */
enum MessageLogStatus: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Bounced = 'bounced';
    case Opened = 'opened';
    case Clicked = 'clicked';
    /** Held back on purpose: channel switched off, blocked address, no permission (BLD-06, BLD-34). */
    case Skipped = 'skipped';
    /** The template could not be sent as it is: missing language, empty variable (BLD-14, BLD-15). */
    case Blocked = 'blocked';

    /**
     * The states in which a message has already left, so its persistent key must never send again (BLD-46).
     *
     * @return list<string>
     */
    public static function leftValues(): array
    {
        return [self::Sent->value, self::Delivered->value, self::Opened->value, self::Clicked->value, self::Bounced->value];
    }

    /**
     * States that never count as a message the recipient got (daily cap).
     *
     * @return list<string>
     */
    public static function notSentValues(): array
    {
        return [self::Failed->value, self::Skipped->value, self::Blocked->value];
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Failed, self::Bounced, self::Blocked => 'danger',
            self::Delivered, self::Opened, self::Clicked => 'success',
            self::Sent => 'info',
            self::Queued, self::Skipped => 'gray',
        };
    }

    public static function labelGroup(): string
    {
        return 'admin.notifications.statuses';
    }
}
