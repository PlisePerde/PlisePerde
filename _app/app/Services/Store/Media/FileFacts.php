<?php

declare(strict_types=1);

namespace App\Services\Store\Media;

use App\Services\Localization\TurkishText;
use Illuminate\Support\Number;

/**
 * What a storefront file link or document card says about a file: its kind from the extension, a short type label, a readable
 * size, and whether the address is on this site (only those may be previewed inside the page).
 */
final readonly class FileFacts
{
    public function __construct(private TurkishText $text) {}

    /**
     * The kind key from config/media.php ("pdf", "sheet"...), or "other" for an extension that is not listed.
     */
    public function kind(string $nameOrUrl): string
    {
        $extension = $this->extension($nameOrUrl);

        /** @var array<string, array{extensions: list<string>}> $types */
        $types = config('media.file_types');

        foreach ($types as $kind => $type) {
            if (in_array($extension, $type['extensions'], true)) {
                return $kind;
            }
        }

        return 'other';
    }

    /**
     * @return array{icon: string, previewable: bool}
     */
    public function profile(string $kind): array
    {
        /** @var array<string, array{icon: string, previewable: bool}> $types */
        $types = config('media.file_types');

        /** @var array{icon: string, previewable: bool} $default */
        $default = config('media.default_file_type');

        return $types[$kind] ?? $default;
    }

    /**
     * The short label next to a file name: the extension in capitals ("PDF").
     */
    public function label(string $nameOrUrl): string
    {
        return $this->text->upper($this->extension($nameOrUrl), 'en');
    }

    /**
     * A size given as a byte count is written in the visitor's language; a text is shown as it is.
     */
    public function size(int|string|null $size): ?string
    {
        if ($size === null || $size === '') {
            return null;
        }

        return is_int($size) ? (string) Number::fileSize($size, 1) : $size;
    }

    /**
     * An address on this host (a path, or a full address with the host of the request) may be shown inside the page.
     */
    public function isSameOrigin(string $url): bool
    {
        $parts = parse_url($url);

        if ($parts === false) {
            return false;
        }

        if (! isset($parts['host'])) {
            return ! isset($parts['scheme']) && ! str_starts_with($url, '//');
        }

        return strcasecmp($parts['host'], request()->getHost()) === 0;
    }

    private function extension(string $nameOrUrl): string
    {
        $path = parse_url($nameOrUrl, PHP_URL_PATH);

        return $this->text->lower(pathinfo(is_string($path) ? $path : $nameOrUrl, PATHINFO_EXTENSION), 'en');
    }
}
