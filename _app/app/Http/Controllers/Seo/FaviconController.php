<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Services\Seo\StoreHead;
use App\Settings\GeneralSettings;
use Illuminate\Http\RedirectResponse;

/**
 * `/favicon.ico`: browsers and crawlers ask for it without reading the page head, so it leads to the icon the head names
 * (`general.favicon`, else the generated app icon). 404 while the shop has no icon at all.
 */
final readonly class FaviconController
{
    public function __invoke(StoreHead $head, GeneralSettings $general): RedirectResponse
    {
        $icon = $head->faviconUrl($general->favicon);

        abort_if($icon === StoreHead::EMPTY_ICON, 404);

        return redirect()->to($icon, 302, ['Cache-Control' => 'public, max-age=3600']);
    }
}
