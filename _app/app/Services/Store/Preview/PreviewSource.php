<?php

declare(strict_types=1);

namespace App\Services\Store\Preview;

use Illuminate\Mail\Mailable;

/**
 * A group of previews for the styleguide: the mails and documents of one area, each built from sample records.
 */
interface PreviewSource
{
    /**
     * Mails by key. The key is the mail view's name (`order-status`) or the name plus a variant (`order-status--shipped`), so every
     * template is covered and a template with several messages can show each.
     *
     * @return array<string, \Closure(SampleRecords): Mailable>
     */
    public function mails(): array;

    /**
     * Documents by key (the pdf view's name, optionally `--variant`).
     *
     * @return array<string, \Closure(SampleRecords): PdfPreview>
     */
    public function pdfs(): array;
}
