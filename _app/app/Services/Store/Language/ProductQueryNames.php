<?php

declare(strict_types=1);

namespace App\Services\Store\Language;

use App\Services\Reviews\ReviewPhotoFilter;

/**
 * The parameter names a product address uses differ per language (wizard choices, the photo filter of the reviews); the values
 * (lengths in millimetres, option keys, quantities) are the same everywhere (SHB-21, URL-42).
 */
final readonly class ProductQueryNames
{
    public function __construct(private ReviewPhotoFilter $photos) {}

    /**
     * @return array<string, string> name in the source language => name in the target language, only where they differ
     */
    public function between(string $source, string $target): array
    {
        $all = config()->array('wizard.query');
        $default = $all[config()->string('store_pages.default_locale')];
        $from = $all[$source] ?? $default;
        $to = $all[$target] ?? $default;
        $names = [$this->photos->parameter($source) => $this->photos->parameter($target)];

        foreach ($from as $key => $name) {
            $names[(string) $name] = (string) ($to[$key] ?? $name);
        }

        return array_filter($names, static fn (string $to, string $from): bool => $to !== $from, ARRAY_FILTER_USE_BOTH);
    }
}
