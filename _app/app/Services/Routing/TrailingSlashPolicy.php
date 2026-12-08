<?php

declare(strict_types=1);

namespace App\Services\Routing;

/**
 * One answer to "does this path end with a slash?" (YON-06…YON-08): pages do, the home path is the slash itself, and files,
 * webhooks, the API, Livewire and the other slashless prefixes never do. The redirect middleware and the URL generator both ask
 * here, so a link the site generates is already the address that answers 200 without a redirect.
 */
final readonly class TrailingSlashPolicy
{
    public function exempts(string $path): bool
    {
        if ($path === '/') {
            return true;
        }

        $segments = explode('/', trim($path, '/'));
        $last = end($segments);

        if (preg_match(config()->string('urls.extension_pattern'), $last) === 1) {
            return true;
        }

        /** @var list<string> $prefixes */
        $prefixes = config('urls.slashless_prefixes');

        return in_array(self::lowercase($segments[0]), $prefixes, true);
    }

    /**
     * ASCII-only lower casing that keeps percent-encoded bytes intact; locale-blind functions are forbidden (AGENTS.md rule 6).
     */
    public static function lowercase(string $value): string
    {
        return (string) preg_replace_callback(
            '/%[0-9A-Fa-f]{2}|[A-Z]+/',
            static fn (array $match): string => $match[0][0] === '%' ? $match[0] : strtr($match[0], 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'),
            $value,
        );
    }
}
