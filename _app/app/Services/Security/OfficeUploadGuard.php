<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Services\Localization\TurkishText;
use ZipArchive;

/**
 * Content check for the documents a visitor may attach to a public form (ADR 0150): a spreadsheet is accepted only as a plain
 * .xlsx package (no macro project, no embedded objects, no external links, not a zip bomb) and a PDF only without script,
 * launch or embedded-file actions (also when they are written with `#xx` name escapes or sit in a compressed stream). Images are not handled here, they are re-encoded (ImageReencoder).
 */
final readonly class OfficeUploadGuard
{
    private const array FORBIDDEN_PACKAGE_PARTS = ['vbaproject.bin', '/embeddings/', '/externallinks/', '/activex/', '/oleobject'];

    private const array FORBIDDEN_PDF_NAMES = ['/JavaScript', '/JS', '/Launch', '/EmbeddedFile', '/RichMedia'];

    public function accepts(string $extension, string $contents): bool
    {
        return match ($extension) {
            'xlsx' => $this->plainSpreadsheet($contents),
            'pdf' => $this->plainPdf($contents),
            default => true,
        };
    }

    private function plainSpreadsheet(string $contents): bool
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');

        if ($path === false) {
            return false;
        }

        try {
            file_put_contents($path, $contents);
            $zip = new ZipArchive;

            if ($zip->open($path, ZipArchive::RDONLY) !== true) {
                return false;
            }

            try {
                return $this->packageIsPlain($zip);
            } finally {
                $zip->close();
            }
        } finally {
            @unlink($path);
        }
    }

    private function packageIsPlain(ZipArchive $zip): bool
    {
        if ($zip->numFiles < 1 || $zip->numFiles > config()->integer('uploads.office_max_entries') || $zip->locateName('[Content_Types].xml') === false) {
            return false;
        }

        $expanded = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $stat = $zip->statIndex($index);

            if ($stat === false) {
                return false;
            }

            $name = '/'.app(TurkishText::class)->lower($stat['name'], 'en');
            $expanded += $stat['size'];

            if ($expanded > config()->integer('uploads.office_max_expanded_bytes') || array_any(self::FORBIDDEN_PACKAGE_PARTS, static fn (string $part): bool => str_contains($name, $part))) {
                return false;
            }
        }

        return ! str_contains(app(TurkishText::class)->lower((string) $zip->getFromName('[Content_Types].xml'), 'en'), 'macroenabled');
    }

    private function plainPdf(string $contents): bool
    {
        if (! str_starts_with($contents, '%PDF-')) {
            return false;
        }

        if ($this->hasActiveContent($contents)) {
            return false;
        }

        $streams = $this->inflatedStreams($contents);

        return $streams !== null && ! array_any($streams, fn (string $stream): bool => $this->hasActiveContent($stream));
    }

    /**
     * Name objects may hide a letter as `#6A` (`/J#61vaScript`), so the escapes are decoded before the forbidden names are looked for.
     */
    private function hasActiveContent(string $text): bool
    {
        $decoded = (string) preg_replace_callback('/#([0-9A-Fa-f]{2})/', static fn (array $match): string => (string) hex2bin($match[1]), $text);

        return array_any(self::FORBIDDEN_PDF_NAMES, static fn (string $name): bool => preg_match('/'.preg_quote($name, '/').'(?![A-Za-z])/', $decoded) === 1);
    }

    /**
     * Flate streams (object streams hide whole dictionaries) are expanded within a size budget and scanned as well. Every
     * `stream` keyword is tried as the start of a stream, so a decoy `stream` inside a string or comment cannot swallow a real one;
     * a stream that is not zlib data is skipped (raw streams are already covered by the scan of the file itself).
     *
     * @return list<string>|null null when the streams together expand past the budget: what cannot be opened cannot be vouched for
     */
    private function inflatedStreams(string $contents): ?array
    {
        $budget = config()->integer('uploads.office_max_expanded_bytes');
        $streams = [];

        if (preg_match_all('/(?<!end)stream\r?\n/', $contents, $starts, PREG_OFFSET_CAPTURE) === false) {
            return null;
        }

        foreach ($starts[0] as [$keyword, $offset]) {
            $begin = $offset + strlen((string) $keyword);
            $end = strpos($contents, 'endstream', $begin);
            $inflated = $this->inflate(substr($contents, $begin, ($end === false ? strlen($contents) : $end) - $begin), $budget);

            if ($inflated === null) {
                return null;
            }

            $budget -= strlen($inflated);
            $streams[] = $inflated;
        }

        return $streams;
    }

    /**
     * @return string|null the expanded data (empty when it is not zlib data); null when it grows past the budget
     */
    private function inflate(string $raw, int $budget): ?string
    {
        $context = @inflate_init(ZLIB_ENCODING_DEFLATE);

        if ($context === false) {
            return '';
        }

        $inflated = '';

        foreach (str_split($raw, 4096) as $chunk) {
            $part = @inflate_add($context, $chunk);

            if ($part === false) {
                return '';
            }

            $inflated .= $part;

            if (strlen($inflated) > $budget) {
                return null;
            }
        }

        return $inflated;
    }
}
