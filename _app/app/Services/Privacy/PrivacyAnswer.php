<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Enums\PrivacyAnswerChannel;

/**
 * The written reply a request is closed with; kept apart from the internal staff note.
 */
final readonly class PrivacyAnswer
{
    public function __construct(public string $text, public PrivacyAnswerChannel $channel) {}
}
