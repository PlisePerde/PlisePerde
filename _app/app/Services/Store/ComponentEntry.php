<?php

declare(strict_types=1);

namespace App\Services\Store;

/**
 * One row of the design system registry (config/design-system.php, DS-30).
 */
final readonly class ComponentEntry
{
    /**
     * @param  list<string>  $anatomy
     * @param  list<string>  $related
     * @param  array<string, string>  $propNotes  prop name => what it does
     * @param  array<string, string>  $slotNotes  slot name => what goes in it
     * @param  array<string, string>  $evidence  what proves a stable entry: test, interaction, specimen, consumer or no_consumer, reviewed
     * @param  array<string, string>  $deprecation  replacement, deprecated_in, remove_in and migration of a deprecated entry
     */
    public function __construct(
        public string $name,
        public string $status,
        public string $since,
        public string $category,
        public array $anatomy,
        public string $useWhen,
        public string $avoidWhen,
        public string $a11y,
        public array $related,
        public array $propNotes = [],
        public array $slotNotes = [],
        public ?string $noSpecimen = null,
        public ?string $noLongSpecimen = null,
        public ?string $stableSince = null,
        public array $evidence = [],
        public array $deprecation = [],
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromConfig(string $name, array $data): self
    {
        return new self(
            $name,
            (string) $data['status'],
            (string) $data['since'],
            (string) $data['category'],
            array_values($data['anatomy'] ?? []),
            (string) $data['use_when'],
            (string) $data['avoid_when'],
            (string) $data['a11y'],
            array_values($data['related'] ?? []),
            $data['props'] ?? [],
            $data['slots'] ?? [],
            isset($data['no_specimen']) ? (string) $data['no_specimen'] : null,
            isset($data['no_long_specimen']) ? (string) $data['no_long_specimen'] : null,
            isset($data['stable_since']) ? (string) $data['stable_since'] : null,
            $data['evidence'] ?? [],
            array_intersect_key($data, array_flip(['replacement', 'deprecated_in', 'remove_in', 'migration'])),
        );
    }

    /** The tag name used in Blade, for example `x-store.button`. */
    public function tag(): string
    {
        return 'x-store.'.$this->name;
    }
}
