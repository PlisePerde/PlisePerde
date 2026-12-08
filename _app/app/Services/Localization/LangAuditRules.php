<?php

declare(strict_types=1);

namespace App\Services\Localization;

/**
 * The reviewed exceptions of the translation gate (config/lang_audit.php): which values may equal the default-language
 * text and which letters betray an untranslated fragment (CEV-33, CEV-34).
 */
final readonly class LangAuditRules
{
    /**
     * @param  list<string>  $sharedTerms
     * @param  array<string, list<string>>  $cognates  language code => words
     * @param  array<string, string>  $sourceOnlyLetters  default language code => letters
     * @param  array<string, string>  $spacing  language code => pattern of a spacing mistake
     */
    public function __construct(private array $sharedTerms = [], private array $cognates = [], private array $sourceOnlyLetters = [], private array $spacing = []) {}

    /**
     * Whether the text breaks the punctuation spacing of its language.
     */
    public function breaksSpacing(string $text, string $code): bool
    {
        return isset($this->spacing[$code]) && preg_match($this->spacing[$code], $text) === 1;
    }

    public static function fromConfig(): self
    {
        /** @var list<string> $shared */
        $shared = config()->array('lang_audit.shared_terms');
        /** @var array<string, list<string>> $cognates */
        $cognates = config()->array('lang_audit.cognates');
        /** @var array<string, string> $letters */
        $letters = config()->array('lang_audit.source_only_letters');

        /** @var array<string, string> $spacing */
        $spacing = config()->array('lang_audit.spacing_mistakes');

        return new self($shared, $cognates, $letters, $spacing);
    }

    /**
     * Whether a value identical to the default-language text is still a real translation in this language.
     */
    public function mayEqualDefault(string $text, string $code): bool
    {
        if (preg_match('/\p{L}{2,}/u', $this->withoutPlaceholders($text)) !== 1) {
            return true;
        }

        return in_array($text, $this->sharedTerms, true) || in_array($text, $this->cognates[$code] ?? [], true);
    }

    /**
     * Whether the text holds a letter that only the default language uses.
     */
    public function hasSourceOnlyLetter(string $text, string $default): bool
    {
        $letters = $this->sourceOnlyLetters[$default] ?? '';

        if ($letters === '') {
            return false;
        }

        // A brand name keeps its own spelling in every language (Paraşüt, İşbaşı): the reviewed shared terms are taken out first.
        $plain = $this->withoutPlaceholders($text);

        $terms = $this->sharedTerms;
        usort($terms, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

        foreach ($terms as $term) {
            $plain = str_replace($term, '', $plain);
        }

        return preg_match('/['.preg_quote($letters, '/').']/u', $plain) === 1;
    }

    private function withoutPlaceholders(string $text): string
    {
        return (string) preg_replace('/:[A-Za-z_]+/', '', $text);
    }
}
