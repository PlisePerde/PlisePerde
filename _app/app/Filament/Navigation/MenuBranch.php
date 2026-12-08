<?php

declare(strict_types=1);

namespace App\Filament\Navigation;

/**
 * One group of the admin menu.
 */
final readonly class MenuBranch
{
    /**
     * @param  non-empty-list<MenuEntry>  $entries
     */
    private function __construct(public string $labelKey, public array $entries) {}

    /**
     * @param  non-empty-list<class-string|MenuEntry>  $entries
     */
    public static function make(string $group, array $entries): self
    {
        return new self(
            'admin.navigation.groups.'.$group,
            array_map(static fn (string|MenuEntry $entry): MenuEntry => is_string($entry) ? MenuEntry::screen($entry) : $entry, $entries),
        );
    }
}
