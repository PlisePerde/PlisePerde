<?php

declare(strict_types=1);

namespace App\Services\Localization;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Which languages of a translated record are missing, held back or outdated.
 */
final class LanguageCoverage
{
    /**
     * @param  list<string>  $codes  the active languages
     * @return array{missing: list<string>, outdated: list<string>}
     */
    public function of(Model $record, array $codes): array
    {
        $translations = $record->getRelationValue('translations');
        $byLocale = $translations instanceof Collection ? $translations->keyBy('locale') : collect();
        $missing = [];
        $outdated = [];

        foreach ($codes as $code) {
            $translation = $byLocale->get($code);

            if (! $translation instanceof Model || (array_key_exists('is_ready', $translation->getAttributes()) && ! $translation->getAttribute('is_ready'))) {
                $missing[] = $code;
            } elseif ($translation->getAttribute('source_changed_at') !== null) {
                $outdated[] = $code;
            }
        }

        return ['missing' => $missing, 'outdated' => $outdated];
    }

    /**
     * @param  list<string>  $codes
     */
    public function summary(Model $record, array $codes): string
    {
        $coverage = $this->of($record, $codes);

        return implode(' · ', array_filter([
            $coverage['missing'] === [] ? null : (string) __('admin_locales.coverage.missing', ['languages' => implode(', ', $coverage['missing'])]),
            $coverage['outdated'] === [] ? null : (string) __('admin_locales.coverage.outdated', ['languages' => implode(', ', $coverage['outdated'])]),
        ]));
    }
}
