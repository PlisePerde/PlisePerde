<?php

declare(strict_types=1);

namespace App\Services\Store\Preview;

/**
 * One document of the styleguide: the same template as HTML and as the PDF bytes, each built only when asked for.
 */
final readonly class PdfPreview
{
    /**
     * @param  \Closure(): string  $html
     * @param  \Closure(): string  $pdf
     */
    public function __construct(private \Closure $html, private \Closure $pdf) {}

    public function markup(): string
    {
        return ($this->html)();
    }

    public function pdf(): string
    {
        return ($this->pdf)();
    }
}
