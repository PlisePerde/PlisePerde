<?php

declare(strict_types=1);

namespace App\Services\Backup\Dump;

interface DatabaseDumper
{
    /**
     * Writes a consistent dump of the default database to `$targetPath`.
     *
     * @return array<string, int> table => rows held by the dump, for the manifest
     *
     * @throws DumpFailed
     */
    public function dump(string $targetPath): array;
}
