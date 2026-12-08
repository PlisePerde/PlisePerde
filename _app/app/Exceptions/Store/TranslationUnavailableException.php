<?php

declare(strict_types=1);

namespace App\Exceptions\Store;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Published content that has no version in the requested language: a 404 whose page says so and links the languages that
 * have it (URL-55). There is no fallback language.
 */
final class TranslationUnavailableException extends NotFoundHttpException
{
    /**
     * @param  non-empty-list<array{name: string, tag: string, url: string}>  $versions
     */
    public function __construct(public readonly array $versions)
    {
        parent::__construct('The content is not available in this language.');
    }
}
