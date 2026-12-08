<?php

declare(strict_types=1);

namespace App\Services\Store;

use Illuminate\Contracts\Config\Repository;

/**
 * Reads the design system registry from config/design-system.php so the styleguide and the tests share one source (DS-30).
 */
final readonly class ComponentRegistry
{
    public function __construct(private Repository $config) {}

    public function version(): string
    {
        return (string) $this->config->get('design-system.version');
    }

    /** @return array<string, string> status => meaning */
    public function statuses(): array
    {
        return $this->config->get('design-system.statuses', []);
    }

    /** @return list<ComponentEntry> in alphabetical order */
    public function components(): array
    {
        $entries = [];

        foreach ($this->config->get('design-system.components', []) as $name => $data) {
            $entries[] = ComponentEntry::fromConfig((string) $name, $data);
        }

        usort($entries, static fn (ComponentEntry $a, ComponentEntry $b): int => $a->name <=> $b->name);

        return $entries;
    }

    /** @return array<string, list<ComponentEntry>> category => entries, in the configured category order */
    public function byCategory(): array
    {
        $groups = array_fill_keys($this->config->get('design-system.categories', []), []);

        foreach ($this->components() as $entry) {
            $groups[$entry->category][] = $entry;
        }

        return array_filter($groups);
    }

    /** @return array<string, int> status => number of components, every status present */
    public function counts(): array
    {
        $counts = array_fill_keys(array_keys($this->statuses()), 0);

        foreach ($this->components() as $entry) {
            $counts[$entry->status] = ($counts[$entry->status] ?? 0) + 1;
        }

        return $counts;
    }

    /** @return list<string> names of the component files that have no registry entry */
    public function unregistered(): array
    {
        $files = glob(resource_path('views/components/store/*.blade.php')) ?: [];
        $registered = array_keys($this->config->get('design-system.components', []));

        return array_values(array_diff(array_map(static fn (string $file): string => basename($file, '.blade.php'), $files), $registered));
    }

    /** @return array<string, mixed> */
    public function governance(): array
    {
        return $this->config->get('design-system.governance', []);
    }

    /** @return list<array<string, mixed>> */
    public function changelog(): array
    {
        return $this->config->get('design-system.changelog', []);
    }

    /** @return list<array{item: string, reason: string}> */
    public function openItems(): array
    {
        return $this->config->get('design-system.open_items', []);
    }
}
