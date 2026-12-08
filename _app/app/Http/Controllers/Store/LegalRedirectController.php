<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Legal\LegalPages;
use App\Services\Routing\ContentUrl;
use Illuminate\Http\RedirectResponse;

/**
 * A former or colloquial name of a legal page (config `legal.former_slugs`, URL-24): one permanent redirect straight to
 * the current address of the same document in the same language.
 */
final readonly class LegalRedirectController
{
    private const int PERMANENT = 301;

    public function __construct(private LegalPages $pages, private ContentUrl $urls) {}

    public function __invoke(string $code): RedirectResponse
    {
        $locale = app()->getLocale();
        $slug = $this->pages->slug($code, $locale);
        abort_if($slug === null, 404);

        return new RedirectResponse($this->urls->path($slug, $locale), self::PERMANENT);
    }
}
