<?php

declare(strict_types=1);

namespace App\Services\Legal;

use Illuminate\Support\Facades\Lang;

/**
 * The texts that must travel inside another text: the withdrawal form belongs to the pre-information form. The importer
 * appends them; a text written by hand in the panel is checked here so a missing appendix is noticed before it is published.
 */
final readonly class LegalAppendices
{
    /** @var array<string, string> appendix code => code of the document it is appended to */
    public const array PARENTS = ['withdrawal_form' => 'preliminary_information_form'];

    /**
     * The first appendix code whose heading is not in the text, or null when every appendix of the document is present
     * (or the language has no known heading to look for).
     */
    public function missing(string $documentCode, string $locale, string $body): ?string
    {
        foreach (array_keys(self::PARENTS, $documentCode, true) as $appendix) {
            $key = "legal_gate.{$appendix}_heading";

            if (Lang::has($key, $locale, false) && ! str_contains($body, (string) trans($key, [], $locale))) {
                return $appendix;
            }
        }

        return null;
    }

    public function warning(string $appendix, string $locale): string
    {
        return (string) __('admin.legal.appendix_missing', ['heading' => trans("legal_gate.{$appendix}_heading", [], $locale)]);
    }
}
