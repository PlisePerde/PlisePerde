<?php

declare(strict_types=1);

namespace App\Services\Routing;

/**
 * The canonical letter case of a path (URL-20, URL-12, ADR-0026): lower case everywhere, except upper-case ULIDs, the mailed
 * tokens and the admin path, which keeps exactly the case it is set to (ADR-0787). A token keeps its case only directly behind the page that carries tokens, so a long upper-case slug is still lower-cased.
 * A public id typed in lower case, behind a page that carries one (or anywhere under the admin path), becomes its upper-case form.
 */
final readonly class PathCase
{
    private const string ANY_CASE_ULID = '/^[0-9a-hjkmnp-tv-z]{26}$/i';

    public function __construct(private AdminPath $adminPath) {}

    public function canonical(string $path): string
    {
        $segments = explode('/', $path);
        $idPages = $this->idPages();
        $tokenPages = $this->tokenPages();
        $adminPath = $this->adminPath->current();
        $previous = '';
        $inPanel = false;
        $canonical = [];

        foreach ($segments as $segment) {
            $isPanelRoot = $canonical === [''] && $segment === $adminPath;

            if ($isPanelRoot) {
                $inPanel = true;
            }

            $canonical[] = match (true) {
                $isPanelRoot, $this->keepsCaseAnywhere($segment), in_array($previous, $tokenPages, true) => $segment,
                ($inPanel || in_array($previous, $idPages, true)) && preg_match(self::ANY_CASE_ULID, $segment) === 1 => strtr($segment, 'abcdefghijklmnopqrstuvwxyz', 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'),
                default => TrailingSlashPolicy::lowercase($segment),
            };
            $previous = TrailingSlashPolicy::lowercase($segment);
        }

        return implode('/', $canonical);
    }

    private function keepsCaseAnywhere(string $segment): bool
    {
        return array_any(config()->array('urls.case_sensitive_segments'), static fn (mixed $pattern): bool => preg_match((string) $pattern, $segment) === 1);
    }

    /**
     * First segments whose next segment is a public id, in every language.
     *
     * @return list<string>
     */
    private function idPages(): array
    {
        $slugs = ['review-photos', ...app(CustomerPanelPaths::class)->slugs('orders')];

        foreach (config()->array('store_pages.pages') as $page) {
            if (isset($page['suffix'])) {
                array_push($slugs, ...array_values($page['slugs']));
            }
        }

        return array_map(strval(...), $slugs);
    }

    /**
     * First segments whose next segment is a mailed token, in every language.
     *
     * @return list<string>
     */
    private function tokenPages(): array
    {
        $panel = app(CustomerPanelPaths::class);
        $slugs = [...$panel->slugs('password_reset'), ...$panel->slugs('email_verification'), ...array_values(config()->array('newsletter.confirm_slugs')), ...array_values(config()->array('privacy.download_slugs'))];

        foreach (config()->array('token_pages') as $page) {
            if ($page['token']) {
                array_push($slugs, ...array_values($page['slugs']));
            }
        }

        return array_map(strval(...), $slugs);
    }
}
