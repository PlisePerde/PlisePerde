<?php

declare(strict_types=1);

namespace App\Services\Localization;

use InvalidArgumentException;

/**
 * Selects the language strings browser components need for the current locale (multilingual.md section 5). Only keys the
 * components declare in `config/js_i18n.php` are ever exposed, and the result holds no session or user data (cacheable per locale).
 */
final readonly class JsTranslations
{
    /**
     * @param  list<string>  $components
     * @return array<string, string> language key => translated text
     */
    public function forComponents(array $components): array
    {
        /** @var array<string, list<string>> $declared */
        $declared = config('js_i18n.components');
        $translations = [];

        foreach ($components as $component) {
            if (! isset($declared[$component])) {
                throw new InvalidArgumentException('Unknown JavaScript component: '.$component);
            }

            foreach ($declared[$component] as $key) {
                $translations[$key] = __($key);
            }
        }

        ksort($translations);

        return $translations;
    }

    /**
     * The `data-i18n` attribute value for a page: JSON, escaped for an HTML attribute by the template.
     *
     * @param  list<string>|null  $components  null selects the default storefront components
     */
    public function attribute(?array $components = null): string
    {
        /** @var list<string> $selected */
        $selected = $components ?? config('js_i18n.default_components');

        return json_encode($this->forComponents($selected), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
