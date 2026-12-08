<?php

declare(strict_types=1);

namespace App\Filament\Navigation;

/**
 * One link of the admin menu: a single screen, or several screens that share the link and are shown as tabs.
 */
final readonly class MenuEntry
{
    /**
     * @param  non-empty-array<class-string, string|null>  $screens  screen => tab label key, in tab order
     */
    private function __construct(public array $screens, public ?string $labelKey) {}

    /**
     * @param  class-string  $screen
     */
    public static function screen(string $screen): self
    {
        return new self([$screen => null], null);
    }

    /**
     * @param  non-empty-array<class-string, string>  $screens
     */
    public static function tabbed(string $label, array $screens): self
    {
        return new self(
            array_map(static fn (string $tab): string => 'admin.menu.tabs.'.$tab, $screens),
            'admin.menu.entries.'.$label,
        );
    }

    public function isTabbed(): bool
    {
        return count($this->screens) > 1;
    }
}
