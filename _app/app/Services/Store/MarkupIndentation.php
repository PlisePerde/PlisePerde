<?php

declare(strict_types=1);

namespace App\Services\Store;

/**
 * Shortens the source indentation of storefront templates to one blank while Blade compiles them, so the HTML budget of a page is
 * spent on markup and not on blanks (CRW-14). One blank has to stay: PHP swallows the line break after a compiled directive, and
 * the blank is then all that separates two attributes or two words. Values printed at run time are never touched, and
 * preformatted blocks are left as written.
 */
final readonly class MarkupIndentation
{
    /** @param list<string> $directories absolute paths of the view directories whose indentation is dropped */
    public function __construct(private array $directories) {}

    public function strip(string $template, ?string $path): string
    {
        if ($path === null || ! $this->covers($path)) {
            return $template;
        }

        $parts = preg_split('#(<(pre|textarea)\b.*?</\2>)#is', $template, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return $template;
        }

        $result = '';

        // The split yields: text, whole block, tag name, text, ... so every third piece starting at zero is free text.
        foreach ($parts as $index => $part) {
            $result .= match ($index % 3) {
                0 => (string) preg_replace('/\n[ \t]+/', "\n ", $part),
                1 => $part,
                default => '',
            };
        }

        return $result;
    }

    private function covers(string $path): bool
    {
        return array_any($this->directories, fn (string $directory): bool => str_starts_with($path, rtrim($directory, '/').'/'));
    }
}
