<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;

/**
 * Legal documents that are not published in an active language (CEV-35, YSL-09): the legal part of the SEO report's
 * "missing translation" list. Read only; a legal text is never published without its own lawyer approval.
 */
final readonly class LegalTranslationGaps
{
    public function __construct(private Locales $locales) {}

    /**
     * @param  string|null  $onlyLocale  limits the result to one language (the report's language filter)
     * @return list<array{problem: string, locale: string, type: string, id: int, name: string}>
     */
    public function findings(?string $onlyLocale = null): array
    {
        /** @var array<string, array<string, string>> $pages */
        $pages = config('legal.pages');
        $documents = DB::table('legal_documents')->whereIn('code_key', array_keys($pages))->orderBy('id')->get(['id', 'code_key']);
        $published = [];

        foreach (DB::table('legal_document_versions')->where('status', 'published')->get(['legal_document_id', 'locale']) as $version) {
            $published[$version->legal_document_id.':'.$version->locale] = true;
        }

        $findings = [];

        foreach ($this->locales->codes() as $locale) {
            if ($onlyLocale !== null && $onlyLocale !== $locale) {
                continue;
            }

            foreach ($documents as $document) {
                if (! isset($published[$document->id.':'.$locale])) {
                    $findings[] = ['problem' => 'missing_translation', 'locale' => $locale, 'type' => 'legal', 'id' => (int) $document->id, 'name' => (string) __('store.legal.documents.'.$document->code_key)];
                }
            }
        }

        return $findings;
    }
}
