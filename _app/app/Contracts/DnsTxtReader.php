<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Reads the TXT records of a host. The seam keeps the mail DNS probe testable without a network.
 */
interface DnsTxtReader
{
    /**
     * @return list<string>|null the joined TXT strings, an empty list when the host has none, null when the lookup itself failed
     */
    public function read(string $host): ?array;
}
