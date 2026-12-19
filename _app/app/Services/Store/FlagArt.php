<?php

declare(strict_types=1);

namespace App\Services\Store;

/**
 * The shop's own flag drawings (`resources/images/flags/{code}.svg`, spec 065 and spec 108) as inline markup, for a page that shows many
 * countries at once: the dealership board prints them where they stand, so no picture is fetched and the shared stylesheet does not
 * grow. A country without a drawing gets nothing; the country is always named in words beside it.
 */
final class FlagArt
{
    /** @var array<string, string|null> */
    private array $drawings = [];

    public function svg(string $code): ?string
    {
        $code = strtolower($code);

        if (! array_key_exists($code, $this->drawings)) {
            $path = resource_path('images/flags/'.$code.'.svg');
            $svg = preg_match('/^[a-z]{2}$/', $code) === 1 && is_file($path) ? trim((string) file_get_contents($path)) : '';
            $this->drawings[$code] = str_starts_with($svg, '<svg ') ? '<svg focusable="false" preserveAspectRatio="xMidYMid slice" '.substr($svg, 5) : null;
        }

        return $this->drawings[$code];
    }
}
