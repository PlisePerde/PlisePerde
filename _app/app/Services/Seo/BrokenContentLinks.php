<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Routing\ContentLinkScanner;
use App\Services\Routing\InternalLinkCheck;
use App\Services\Routing\RedirectResolver;
use App\ValueObjects\ResolvedRedirect;

/**
 * Texts that link to an address of this shop which does not open or only gets there through a redirect (CA-02); the same
 * scan the address report uses.
 */
final readonly class BrokenContentLinks
{
    public function __construct(private ContentLinkScanner $scanner, private InternalLinkCheck $links, private RedirectResolver $redirects) {}

    /**
     * @return array<string, true> `type:id@locale` of every text holding such a link
     */
    public function holders(): array
    {
        $holders = [];

        foreach ($this->scanner->links() as $found) {
            $path = $this->links->pathOf($found['link']);

            if ($path !== null && ($this->redirects->resolve($path) instanceof ResolvedRedirect || ! $this->links->opens($path))) {
                $holders[$found['type'].':'.$found['id'].'@'.$found['locale']] = true;
            }
        }

        return $holders;
    }
}
