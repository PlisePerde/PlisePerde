<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How the crew answers one checklist item. "Not applicable" always comes with a written reason (AO-03).
 */
enum ChecklistAnswer: string
{
    case Done = 'done';
    case NotDone = 'not_done';
    case NotApplicable = 'not_applicable';

    /**
     * @return array<string, string> value => name
     */
    public static function options(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(static fn (self $answer): string => (string) __('visit_checklist.answers.'.$answer->value), self::cases()));
    }
}
