<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum MenuLocation: string implements HasLabel
{
    use HasTranslatedLabel;

    case Header = 'header';
    case TopBar = 'top_bar';
    case FooterPrimary = 'footer_primary';
    case FooterSecondary = 'footer_secondary';
    case MobileTab = 'mobile_tab';

    /**
     * Footer menus have column headings (top level) with links (second level); the top bar and the tab bar are flat.
     */
    public function isFooter(): bool
    {
        return $this === self::FooterPrimary || $this === self::FooterSecondary;
    }

    public function maxItems(): ?int
    {
        return $this === self::MobileTab ? config()->integer('menus.mobile_tab_limit') : null;
    }

    public function allowsChildren(): bool
    {
        return $this !== self::MobileTab && $this !== self::TopBar;
    }

    public static function labelGroup(): string
    {
        return 'admin.menus.locations';
    }
}
