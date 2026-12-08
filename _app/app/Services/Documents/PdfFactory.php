<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Services\Operations\MemoryLimit;
use Barryvdh\DomPDF\Facade\Pdf;
use Dompdf\Dompdf;

/**
 * The one place that turns document HTML into PDF bytes: DomPDF only (DOK-01), remote files off (DOK-06, package default),
 * the self-hosted fonts subset into the file (DOK-04) and, on a sheet of more than one page, "Page 2 / 3" on every page
 * in the document language.
 */
final readonly class PdfFactory
{
    private const string FONT = 'DejaVu Sans';

    private const float PAGE_NUMBER_SIZE = 8.0;

    /** Distance of the page number from the right and bottom edge, in points. */
    private const float PAGE_NUMBER_MARGIN = 36.0;

    public function render(string $html, string $paper = 'a4', string $orientation = 'portrait', ?string $pageNumberLocale = null): string
    {
        // Font subsetting alone passes 128M, the default of a command line or an unconfigured pool.
        app(MemoryLimit::class)->atLeast(config()->string('documents.pdf_memory_limit'));

        $this->ensureFontDirectories();

        $pdf = Pdf::loadHTML($html)->setOption(['isFontSubsettingEnabled' => true])->setPaper($paper, $orientation);
        $pdf->render();

        if ($pageNumberLocale !== null) {
            $this->numberPages($pdf->getDomPDF(), $pageNumberLocale);
        }

        $bytes = $pdf->output();
        unset($pdf);
        gc_collect_cycles();

        return $bytes;
    }

    /**
     * A clean install has no `storage/fonts` yet and DomPDF's font cache fails with a bare `fopen` error when it cannot write there
     * (git ignores the cache, so the folder never ships): the folders the engine is configured to write to are made first.
     */
    private function ensureFontDirectories(): void
    {
        foreach (array_unique([config()->string('dompdf.options.font_dir'), config()->string('dompdf.options.font_cache')]) as $directory) {
            if (! is_dir($directory) && ! @mkdir($directory, 0775, true) && ! is_dir($directory)) {
                throw new \RuntimeException('The PDF font folder cannot be created: '.$directory);
            }
        }
    }

    private function numberPages(Dompdf $engine, string $locale): void
    {
        $canvas = $engine->getCanvas();

        if ($canvas->get_page_count() < 2) {
            return;
        }

        $text = (string) __('documents_blocks.page', ['page' => '{PAGE_NUM}', 'pages' => '{PAGE_COUNT}'], $locale);
        $metrics = $engine->getFontMetrics();
        $font = (string) $metrics->getFont(self::FONT);
        $width = $metrics->getTextWidth(str_replace(['{PAGE_NUM}', '{PAGE_COUNT}'], '88', $text), $font, self::PAGE_NUMBER_SIZE);

        $canvas->page_text($canvas->get_width() - $width - self::PAGE_NUMBER_MARGIN, $canvas->get_height() - self::PAGE_NUMBER_MARGIN, $text, $font, self::PAGE_NUMBER_SIZE);
    }
}
