<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class AiBotSettings extends Settings
{
    /** @phpstan-var array<int|string, mixed> */
    public array $rules;

    public bool $content_signal_enabled;

    public bool $content_signal_search;

    public bool $content_signal_ai_input;

    public bool $content_signal_ai_train;

    public int $llms_full_max_kilobytes;

    public static function group(): string
    {
        return 'ai_bots';
    }
}
