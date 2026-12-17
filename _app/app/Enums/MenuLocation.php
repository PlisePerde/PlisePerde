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
     * Footer menus have column headings (top level) with links (second level); the top bar opens a list under an item (spec 099);
     * only the tab bar is flat.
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
        return $this !== self::MobileTab;
    }

    public static function labelGroup(): string
    {
        return 'admin.menus.locations';
    }
}
