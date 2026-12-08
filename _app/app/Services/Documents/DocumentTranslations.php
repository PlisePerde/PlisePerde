<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\DocumentType;
use App\Exceptions\Documents\MissingDocumentTranslationException;
use App\Services\Localization\Locales;
use App\Services\Notifications\StaffAlerts;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Lang;

/**
 * The translation gate of customer documents (DOK-11): every text the document prints must exist in its language, checked
 * against the keys of the default language. A gap blocks the document and tells the staff once a day.
 */
final readonly class DocumentTranslations
{
    private const string PERMISSION = 'ViewAny:Order';

    public function __construct(private Locales $locales, private StaffAlerts $alerts) {}

    /**
     * @throws MissingDocumentTranslationException
     */
    public function assertComplete(DocumentType $type, string $locale): void
    {
        $missing = $this->missing($type, $locale);

        if ($missing === []) {
            return;
        }

        if (Cache::add('document-translation-alert:'.$type->value.':'.$locale, true, now()->addDay())) {
            $this->alerts->toHolders(self::PERMISSION, new StaffNotice(
                (string) __('documents_admin.missing_translation.title', ['locale' => $locale], 'tr'),
                StaffNoticeLevel::Danger,
                (string) __('documents_admin.missing_translation.body', ['document' => __('documents_admin.types.'.$type->value, [], 'tr'), 'keys' => implode(', ', array_slice($missing, 0, 5))], 'tr'),
            ));
        }

        throw MissingDocumentTranslationException::for($type, $locale, $missing);
    }

    /**
     * @return list<string> keys the language does not have
     */
    public function missing(DocumentType $type, string $locale): array
    {
        $default = $this->locales->default()->code;

        if ($locale === $default) {
            return [];
        }

        $missing = [];

        foreach ($type->translationGroups() as $group) {
            $source = Lang::get($group, [], $default);
            $keys = is_array($source) ? array_map(static fn (string $key): string => $group.'.'.$key, array_keys(Arr::dot($source))) : [$group];

            foreach ($keys as $key) {
                if (! Lang::hasForLocale($key, $locale)) {
                    $missing[] = $key;
                }
            }
        }

        return $missing;
    }
}
