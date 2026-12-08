<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Contracts\ContentTypePage;
use App\Models\Slug;
use App\Services\Routing\ShortLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * A short campaign address at the root (URL-54, url-rules.md §12): the click of a person is counted and the visitor goes on to the target with
 * its campaign parameters. 302, because campaigns end (Q-104, ADR-0161); never indexed, never cached.
 */
final readonly class ShortLinkController implements ContentTypePage
{
    public function __construct(private ShortLinks $links) {}

    public function show(Slug $slug, string $locale, Request $request): RedirectResponse
    {
        $target = (string) $slug->short_link_target;

        abort_unless($this->links->isSitePath($target), 404);
        // A campaign that has ended is gone, not missing (BY-03); the visit is not a click.
        abort_if($slug->hasExpired(), 410);

        // A crawler or link-preview robot follows the address too; it is sent on but is not a visitor, so it is not counted.
        if (preg_match(config()->string('seo.bot_user_agent_pattern'), (string) $request->userAgent()) !== 1) {
            $this->links->countClick($slug);
        }

        // Not url(): the URL generator trims the trailing slash the target must keep.
        return new RedirectResponse($request->getSchemeAndHttpHost().$target, config()->integer('urls.short_link_status'), [
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
