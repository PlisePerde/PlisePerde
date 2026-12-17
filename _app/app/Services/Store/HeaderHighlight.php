<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Routing\ShortLinks;
use App\Settings\AppearanceSettings;

/**
 * The highlighted link at the end of the header's main menu and in the mobile menu (ADR-0828): a text and a page of this site per
 * language, written under Settings › Appearance. A language without both, or with a path that is not a page of this site, shows nothing.
 */
final readonly class HeaderHighlight
{
    public function __construct(private AppearanceSettings $appearance, private ShortLinks $links) {}

    /**
     * @return array{label: string, url: string, active: bool}|null
     */
    public function current(string $locale, string $currentPath): ?array
    {
        $label = trim($this->appearance->header_highlight_text[$locale] ?? '');
        $path = trim($this->appearance->header_highlight_link[$locale] ?? '');

        if ($label === '' || $path === '' || ! $this->links->isSitePath($path)) {
            return null;
        }

        return ['label' => $label, 'url' => $path, 'active' => rtrim($path, '/') === rtrim($currentPath, '/')];
    }
}
