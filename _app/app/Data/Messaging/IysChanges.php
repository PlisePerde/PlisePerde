<?php

declare(strict_types=1);

namespace App\Data\Messaging;

/**
 * A page of changes from the İYS and the cursor to ask for the next page.
 */
final readonly class IysChanges
{
    /**
     * @param  list<IysChange>  $changes
     */
    public function __construct(public array $changes, public ?string $nextCursor = null) {}
}
