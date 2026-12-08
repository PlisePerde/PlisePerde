<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The part of a visit a checklist item belongs to; the crew screen groups the items in this order (AO-03).
 */
enum ChecklistStage: string
{
    case Before = 'before';
    case Work = 'work';
    case Handover = 'handover';

    public function label(): string
    {
        return (string) __('visit_checklist.stages.'.$this->value);
    }

    /**
     * @return array<string, string> value => name
     */
    public static function options(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(static fn (self $stage): string => $stage->label(), self::cases()));
    }
}
