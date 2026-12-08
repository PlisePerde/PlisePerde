<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Exceptions\Localization\MissingLanguageException;
use App\Services\Localization\TemplateLanguage;
use App\Services\Messaging\StaffTemplateAlert;

/**
 * A document is produced in the language of its reader or not at all; the staff who manage templates are told (DIL-13).
 */
final readonly class DocumentLanguage
{
    public function __construct(private TemplateLanguage $language, private StaffTemplateAlert $alert) {}

    /**
     * @param  callable(): string  $render
     *
     * @throws MissingLanguageException
     */
    public function render(string $document, string $locale, callable $render): string
    {
        try {
            return $this->language->strict($locale, $render);
        } catch (MissingLanguageException $exception) {
            report($exception);
            $this->alert->notify('document:'.$document);

            throw $exception;
        }
    }
}
