<?php

declare(strict_types=1);

namespace App\Exceptions\Content;

use RuntimeException;

/**
 * Why a question could not be saved; `reason` is the key of the staff-facing message (`faq.admin.errors.{reason}`).
 */
final class FaqException extends RuntimeException
{
    private function __construct(public readonly string $reason, public readonly ?string $locale = null)
    {
        parent::__construct('Faq not saved: '.$reason);
    }

    public static function questionRequired(string $locale): self
    {
        return new self('question_required', $locale);
    }

    public static function answerRequired(string $locale): self
    {
        return new self('answer_required', $locale);
    }
}
