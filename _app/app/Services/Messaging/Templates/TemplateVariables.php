<?php

declare(strict_types=1);

namespace App\Services\Messaging\Templates;

use App\Services\Messaging\Mail\TemplateRequirements;

/**
 * The variables staff may put into the text they add to an e-mail template (CK-028): each is read from the values the
 * message already has, so the editor can only offer what the template really holds. Codes, links and statuses are never offered.
 */
final readonly class TemplateVariables
{
    /** Variable name => names of the message values it can be read from, first match wins. */
    private const array SOURCES = [
        'brand' => ['brand'],
        'customer_name' => ['name'],
        'order_number' => ['number', 'orderNumber'],
        'amount' => ['amount'],
    ];

    private const string LITERAL = '/\{\{\s*([A-Za-z_][A-Za-z0-9_]*)\s*\}\}/';

    public function __construct(private TemplateRequirements $requirements) {}

    /**
     * @return list<string> the variables a template offers
     */
    public function names(string $templateKey): array
    {
        $held = $this->requirements->variablesOf($templateKey);
        $names = ['brand'];

        foreach (self::SOURCES as $name => $sources) {
            if ($name !== 'brand' && array_intersect($sources, $held) !== []) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * @param  array<string, mixed>  $data  the values of the message
     * @return array<string, string> variable => text, only for the variables the template offers and the message holds
     */
    public function values(string $templateKey, array $data): array
    {
        $values = [];

        foreach ($this->names($templateKey) as $name) {
            foreach (self::SOURCES[$name] as $source) {
                $value = $data[$source] ?? null;

                if (is_string($value) && trim($value) !== '') {
                    $values[$name] = $value;

                    break;
                }
            }
        }

        return $values;
    }

    /**
     * The variables a text names that the template does not offer, both the editor's tags and braces typed by hand.
     *
     * @param  list<string>  $allowed
     * @return list<string>
     */
    public function unknown(string $html, array $allowed): array
    {
        $used = [];

        if (preg_match_all('/<[^>]*data-type="(?:mergeTag|rawHtmlMergeTag)"[^>]*>/', $html, $tags) > 0) {
            foreach ($tags[0] as $tag) {
                if (preg_match('/data-id="([^"]*)"/', $tag, $id) === 1) {
                    $used[] = $id[1];
                }
            }
        }

        if (preg_match_all(self::LITERAL, strip_tags($html), $literals) > 0) {
            array_push($used, ...$literals[1]);
        }

        return array_values(array_unique(array_diff($used, $allowed)));
    }

    /**
     * Braces typed by hand that name an offered variable are replaced by its value (the editor's own tags are replaced by the renderer).
     *
     * @param  array<string, string>  $values
     */
    public function fillLiterals(string $html, array $values): string
    {
        return (string) preg_replace_callback(self::LITERAL, static fn (array $match): string => isset($values[$match[1]]) ? e($values[$match[1]]) : '', $html);
    }
}
