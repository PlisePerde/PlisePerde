<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Data\Ai\AiFacts;
use App\Enums\AiContentType;
use App\Services\Localization\ScaledDecimal;
use App\Services\Localization\TurkishText;
use App\ValueObjects\Dimensions;

/**
 * Compares a generated product text with the catalog (ICR-64). A price figure, or an "at most / at least N cm" claim that matches
 * none of the product's limits, is a conflict that blocks "Apply"; other dimensions are only noted. Each finding is
 * `{kind: price|max_size|min_size|size, found: text}`; the screen turns a kind into words.
 */
final readonly class ContentConflictChecker
{
    public const string PRICE = 'price';

    public const string MAX_SIZE = 'max_size';

    public const string MIN_SIZE = 'min_size';

    public const string SIZE = 'size';

    private const string SIZE_PATTERN = '/(\d+(?:[.,]\d+)?)\s*(mm|cm)\b/iu';

    public function __construct(private TurkishText $text) {}

    /**
     * What the findings mean for a content type (ICR-64). A product or category text goes straight to the live page, so a conflict
     * blocks "Apply"; a blog post, FAQ or guide stays a draft where a price can be editorial, so every finding is only a note.
     * Legal drafts and alt texts are not compared with the catalog.
     *
     * @return array{conflicts: list<array{kind: string, found: string}>, notes: list<array{kind: string, found: string}>}
     */
    public function review(AiContentType $type, string $text, ?AiFacts $facts): array
    {
        return match ($type) {
            AiContentType::ProductDescription, AiContentType::CategoryText => $this->check($text, $facts),
            AiContentType::BlogDraft, AiContentType::Faq, AiContentType::Guide => ['conflicts' => [], 'notes' => array_merge(...array_values($this->check($text, $facts)))],
            AiContentType::LegalDraft, AiContentType::AltText => ['conflicts' => [], 'notes' => []],
        };
    }

    /**
     * @return array{conflicts: list<array{kind: string, found: string}>, notes: list<array{kind: string, found: string}>}
     */
    public function check(string $text, ?AiFacts $facts): array
    {
        $conflicts = [];
        $notes = [];
        $claimed = [];

        if (preg_match_all($this->pricePattern(), $text, $prices) > 0) {
            foreach ($prices[0] as $found) {
                $conflicts[] = ['kind' => self::PRICE, 'found' => trim($found)];
            }
        }

        if ($facts?->limits !== null && preg_match_all($this->claimPattern(), $text, $claims, PREG_SET_ORDER) > 0) {
            foreach ($claims as $claim) {
                $millimetres = $this->millimetres($claim[2], $claim[3]);
                $isMax = in_array(rtrim($this->text->lower($claim[1], 'en'), '.'), $this->words('max'), true);
                $allowed = $isMax ? [$facts->limits['max_width'], $facts->limits['max_height']] : [$facts->limits['min_width'], $facts->limits['min_height']];
                $claimed[] = $claim[0];

                if (array_filter($allowed, static fn (?int $limit): bool => $limit !== null) !== [] && ! in_array($millimetres, $allowed, true)) {
                    $conflicts[] = ['kind' => $isMax ? self::MAX_SIZE : self::MIN_SIZE, 'found' => $claim[0]];
                }
            }
        }

        if (preg_match_all(self::SIZE_PATTERN, $text, $sizes) > 0) {
            foreach ($sizes[0] as $found) {
                if (! array_filter($claimed, static fn (string $claim): bool => str_contains($claim, $found))) {
                    $notes[] = ['kind' => self::SIZE, 'found' => $found];
                }
            }
        }

        return ['conflicts' => $conflicts, 'notes' => $notes];
    }

    /**
     * @return list<string>
     */
    private function words(string $kind): array
    {
        return array_values(array_map(strval(...), config()->array('ai.conflict_words.'.$kind)));
    }

    private function pricePattern(): string
    {
        $currencies = implode('|', array_map(static fn (string $token): string => str_contains($token, '?') ? $token : preg_quote($token, '/'), $this->words('currencies')));

        return '/(?:(?:'.$currencies.')\s?\d[\d.,]*|\d[\d.,]*\s?(?:'.$currencies.')(?![\p{L}]))/iu';
    }

    private function claimPattern(): string
    {
        $words = implode('|', array_map(static fn (string $word): string => preg_quote($word, '/'), [...$this->words('max'), ...$this->words('min')]));

        return '/\b('.$words.')\.?\s+(\d+(?:[.,]\d+)?)\s*(mm|cm|m)\b/iu';
    }

    private function millimetres(string $number, string $unit): int
    {
        return ScaledDecimal::parse(str_replace(',', '.', $number), match ($this->text->lower($unit, 'en')) {
            'm' => 3,
            'cm' => 1,
            default => 0,
        }) ?? 0;
    }
}
