<?php

declare(strict_types=1);

namespace App\Services\Localization;

use Illuminate\Support\Facades\Log;

/**
 * Every interface key found neither in the page language nor in the fallback one is logged once per process, with its name
 * (multilingual.md §7). While a customer document or message is being rendered the keys are also collected, so the sender
 * can refuse to produce a text in another language (DIL-13).
 */
final class MissingTranslations
{
    /** `group.item` with no blank: a sentence passed to __() as its own key is not an interface key. */
    private const string KEY_SHAPE = '/^[A-Za-z0-9_\-:\/]+\.[A-Za-z0-9_.\-]+$/';

    /** The validator asks for these on purpose and falls back to its own wording when they are absent. */
    private const array OPTIONAL_PREFIXES = ['validation.custom.', 'validation.attributes.', 'validation.values.'];

    /** @var array<string, true> */
    private array $logged = [];

    /** @var list<array<string, true>> one set per running collection, the innermost last */
    private array $collections = [];

    public function record(string $key, ?string $locale): void
    {
        if (preg_match(self::KEY_SHAPE, $key) !== 1 || $this->isOptional($key)) {
            return;
        }

        $locale ??= app()->getLocale();

        foreach (array_keys($this->collections) as $index) {
            $this->collections[$index][$key] = true;
        }

        if (isset($this->logged[$locale.'|'.$key])) {
            return;
        }

        $this->logged[$locale.'|'.$key] = true;
        Log::warning('Missing translation key', ['key' => $key, 'locale' => $locale]);
    }

    /**
     * @template TResult
     *
     * @param  callable(): TResult  $render
     * @return array{0: TResult, 1: list<string>} the result and the keys that were missing while it was produced
     */
    public function collect(callable $render): array
    {
        $this->collections[] = [];

        try {
            $result = $render();

            return [$result, array_keys(array_last($this->collections))];
        } finally {
            array_pop($this->collections);
        }
    }

    /**
     * @return list<string> the keys missing so far in the running collection, empty outside one
     */
    public function current(): array
    {
        return $this->collections === [] ? [] : array_keys(array_last($this->collections));
    }

    private function isOptional(string $key): bool
    {
        return array_any(self::OPTIONAL_PREFIXES, fn (string $prefix): bool => str_starts_with($key, $prefix));
    }
}
