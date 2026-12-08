<?php

declare(strict_types=1);

namespace App\Services\Settings;

/**
 * Dry-run outcome of a settings import: what would change and what was refused.
 */
final readonly class SettingsImportReport
{
    /**
     * @param  array<string, array{old: mixed, new: mixed}>  $changes  key => values
     * @param  list<string>  $ignored  Unknown keys (also aliases, SET-14) or encrypted keys present in the file.
     * @param  array<string, string>  $invalid  key => reason; any entry blocks the whole import.
     * @param  list<string>  $secretsToFill  encrypted keys the file left out that have no value here yet
     * @param  array<string, string>  $missingFiles  file settings key => referenced path that is not on this disk
     */
    public function __construct(
        public array $changes,
        public array $ignored,
        public array $invalid,
        public array $secretsToFill = [],
        public array $missingFiles = [],
    ) {}

    /**
     * Keys of the changes that need a confirmation of their own (AYR-10, AYR-16): the admin path and the site address.
     *
     * @return list<string>
     */
    public function criticalKeys(): array
    {
        return array_values(array_intersect(array_keys($this->changes), SettingsExporter::CRITICAL_KEYS));
    }

    public function canApply(): bool
    {
        return $this->invalid === [];
    }
}
