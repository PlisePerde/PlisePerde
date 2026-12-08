<?php

declare(strict_types=1);

namespace App\Services\Store\Preview;

use Illuminate\Mail\Mailable;
use Symfony\Component\Finder\Finder;

/**
 * Every preview source in `Sources/`, merged: the one place the styleguide asks for a mail or a document by key.
 */
final class PreviewRegistry
{
    /**
     * @return array<string, \Closure(SampleRecords): Mailable>
     */
    public function mails(): array
    {
        $all = [];

        foreach ($this->sources() as $source) {
            $all = [...$all, ...$source->mails()];
        }

        ksort($all);

        return $all;
    }

    /**
     * @return array<string, \Closure(SampleRecords): PdfPreview>
     */
    public function pdfs(): array
    {
        $all = [];

        foreach ($this->sources() as $source) {
            $all = [...$all, ...$source->pdfs()];
        }

        ksort($all);

        return $all;
    }

    /**
     * @return list<PreviewSource>
     */
    private function sources(): array
    {
        $sources = [];

        foreach ((new Finder)->files()->in(__DIR__.'/Sources')->name('*.php') as $file) {
            $class = __NAMESPACE__.'\\Sources\\'.$file->getBasename('.php');

            if (is_subclass_of($class, PreviewSource::class)) {
                $sources[] = app($class);
            }
        }

        return $sources;
    }
}
