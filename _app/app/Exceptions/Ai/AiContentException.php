<?php

declare(strict_types=1);

namespace App\Exceptions\Ai;

use RuntimeException;

/**
 * A refusal of the AI content flow. `reason` is a key of `ai_content.errors`; the message never carries provider output or a credential.
 */
final class AiContentException extends RuntimeException
{
    private function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }

    public static function notConfigured(): self
    {
        return new self('not_configured');
    }

    public static function personalData(): self
    {
        return new self('personal_data');
    }

    public static function providerFailed(): self
    {
        return new self('provider_failed');
    }

    public static function emptyAnswer(): self
    {
        return new self('empty_answer');
    }

    public static function targetMissing(): self
    {
        return new self('target_missing');
    }

    public static function translationMissing(): self
    {
        return new self('translation_missing');
    }

    public static function conflict(): self
    {
        return new self('conflict');
    }

    public static function alreadyApplied(): self
    {
        return new self('already_applied');
    }

    public static function limitReached(): self
    {
        return new self('limit_reached');
    }

    public static function alreadyRunning(): self
    {
        return new self('already_running');
    }

    public static function topicRequired(): self
    {
        return new self('topic_required');
    }
}
