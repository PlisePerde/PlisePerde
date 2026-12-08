<?php

declare(strict_types=1);

namespace App\Services\Localization;

use App\Exceptions\Localization\MissingLanguageException;
use Illuminate\Translation\Translator;

/**
 * Renders a customer message or document in one language only: the fallback language is switched off while it is produced,
 * so a text that language lacks never appears silently in the shop's main language (DIL-13, CEV-23).
 */
final readonly class TemplateLanguage
{
    public function __construct(private Translator $translator, private MissingTranslations $missing) {}

    /**
     * A missing key shows as its raw name; the e-mail gate (OutgoingMailPolicy) then stops the message.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $render
     * @return TResult
     */
    public function withoutFallback(string $locale, callable $render): mixed
    {
        $previous = $this->translator->getFallback();
        $this->translator->setFallback($locale);

        try {
            return $render();
        } finally {
            $this->translator->setFallback($previous);
        }
    }

    /**
     * For output that has no later gate (a PDF): nothing is returned when a text is missing.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $render
     * @return TResult
     *
     * @throws MissingLanguageException
     */
    public function strict(string $locale, callable $render): mixed
    {
        [$result, $keys] = $this->missing->collect(fn (): mixed => $this->withoutFallback($locale, $render));

        if ($keys !== []) {
            throw new MissingLanguageException($locale, $keys);
        }

        return $result;
    }
}
