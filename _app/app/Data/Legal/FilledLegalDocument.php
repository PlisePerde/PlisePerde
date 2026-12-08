<?php

declare(strict_types=1);

namespace App\Data\Legal;

/**
 * One legal text filled with an order's data: the plain paragraphs shown on the payment page and the HTML copy that is stored.
 */
final readonly class FilledLegalDocument
{
    /**
     * @param  list<string>  $paragraphs  plain text; escaped by whoever prints it
     */
    public function __construct(
        public string $code,
        public int $versionId,
        public string $title,
        public array $paragraphs,
        public string $html,
    ) {}
}
