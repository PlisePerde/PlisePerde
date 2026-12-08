<?php

declare(strict_types=1);

namespace App\Data\Merchant;

/**
 * The rows of one feed and the products left out of it with the single reason each (GMC-02).
 */
final readonly class FeedResult
{
    /**
     * @param  list<array<string, string>>  $rows  column => value
     * @param  list<array{product: string, reason: string}>  $excluded
     * @param  list<array{product: string, reason: string}>  $warnings  products that are listed but miss a recommended value (§4 missing-field report)
     */
    public function __construct(public array $rows, public array $excluded, public array $warnings = []) {}
}
