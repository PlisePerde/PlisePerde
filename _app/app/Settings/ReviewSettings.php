<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class ReviewSettings extends Settings
{
    public ?int $title_max_chars = null;

    public ?int $body_min_chars = null;

    public ?int $body_max_chars = null;

    public int $max_photos;

    public ?int $question_max_chars = null;

    public static function group(): string
    {
        return 'reviews';
    }
}
