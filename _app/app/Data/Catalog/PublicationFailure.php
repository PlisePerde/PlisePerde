<?php

declare(strict_types=1);

namespace App\Data\Catalog;

/**
 * One unmet publication condition, numbered as in docs/03-domain/catalog.md §2.2 so the editor knows what to fix (KAT-05).
 */
final readonly class PublicationFailure
{
    /**
     * @param  array<string, int|string>  $parameters
     */
    public function __construct(public int $condition, public string $reason, public array $parameters = []) {}

    public function message(): string
    {
        return (string) trans('product_publication.condition', [
            'number' => $this->condition,
            'reason' => (string) trans('product_publication.reasons.'.$this->reason, $this->parameters),
        ]);
    }
}
