<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Exceptions\Routing\RedirectLoopException;
use App\Models\Slug;
use App\Services\Localization\Locales;
use App\Services\Routing\RedirectManager;
use Illuminate\Support\Str;

/**
 * Loads the 301 map of a previous site (T-2.15.08, Q-98): one row per old address, `old,new[,status]`. A row is written through
 * `RedirectManager`, so a chain or a loop can never be created. Rows that would hijack live content, point at nothing or are
 * malformed are skipped and reported, never half-applied. With `$dryRun` nothing is written.
 */
final readonly class LegacyRedirectImporter
{
    private const array STATUSES = [301, 302, 410];

    public function __construct(private RedirectManager $redirects, private Locales $locales) {}

    /**
     * @return array{imported: int, skipped: list<array{line: int, reason: string}>}
     */
    public function import(string $csv, bool $dryRun = false): array
    {
        $imported = 0;
        $skipped = [];

        foreach (preg_split('/\R/u', trim($csv)) ?: [] as $index => $line) {
            $line = trim($line);
            $number = $index + 1;

            if ($line === '' || ($index === 0 && preg_match('/^(old|source|from)/i', $line) === 1)) {
                continue;
            }

            $reason = $this->row(str_getcsv($line, escape: ''), $dryRun);

            if ($reason === null) {
                $imported++;
            } else {
                $skipped[] = ['line' => $number, 'reason' => $reason];
            }
        }

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    /**
     * @param  array<int, string|null>  $cells
     * @return string|null why the row was refused, null when it was applied (or would be)
     */
    private function row(array $cells, bool $dryRun): ?string
    {
        $source = $this->path((string) ($cells[0] ?? ''));
        $status = (int) (trim((string) ($cells[2] ?? '')) === '' ? 301 : $cells[2]);

        if ($source === null) {
            return 'invalid_source';
        }

        if (! in_array($status, self::STATUSES, true)) {
            return 'invalid_status';
        }

        if ($this->isLive($source)) {
            return 'live_content';
        }

        if ($status === 410) {
            if (! $dryRun) {
                $this->redirects->gone($source, 'manual');
            }

            return null;
        }

        $target = $this->path((string) ($cells[1] ?? ''));

        if ($target === null) {
            return 'invalid_target';
        }

        if ($target === $source) {
            return 'loop';
        }

        if (! $this->isLive($target)) {
            return 'target_missing';
        }

        try {
            if (! $dryRun) {
                $this->redirects->create($source, $target, 'manual', $status);
            }
        } catch (RedirectLoopException) {
            return 'loop';
        }

        return null;
    }

    /**
     * An old address as a path of this site: a full URL loses its scheme, host and query; a page address ends with "/",
     * a file-like one (.xml, .pdf, .html) keeps its shape.
     */
    private function path(string $value): ?string
    {
        $value = trim($value);
        $path = (string) (str_contains($value, '://') ? parse_url($value, PHP_URL_PATH) : Str::before($value, '?'));
        $path = '/'.ltrim($path, '/');

        if ($value === '') {
            return null;
        }

        if (preg_match('#^/[A-Za-z0-9._~%/-]*$#', $path) !== 1) {
            return null;
        }

        return preg_match('#\.[A-Za-z0-9]{2,5}$#', $path) === 1 ? $path : rtrim($path, '/').'/';
    }

    /**
     * Whether the path is an address of this site that answers today: a home page, a content slug or a legal page.
     */
    private function isLive(string $path): bool
    {
        $segments = array_values(array_filter(explode('/', $path), static fn (string $part): bool => $part !== ''));
        $locale = $this->locales->default()->code;

        if ($segments !== [] && $this->locales->isActive($segments[0]) && $segments[0] !== $locale) {
            $locale = $segments[0];
            $segments = array_slice($segments, 1);
        }

        if ($segments === []) {
            return true;
        }

        $slug = $segments[0];

        return count($segments) === 1 && (Slug::query()->where('locale', $locale)->where('slug', $slug)->exists() || $this->isLegal($slug, $locale));
    }

    private function isLegal(string $slug, string $locale): bool
    {
        foreach (config()->array('legal.pages') as $slugs) {
            if (is_array($slugs) && ($slugs[$locale] ?? null) === $slug) {
                return true;
            }
        }

        return false;
    }
}
