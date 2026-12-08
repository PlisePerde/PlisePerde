<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Seo\Schema\SchemaOverrideMerger;
use InvalidArgumentException;
use JsonException;

/**
 * Reads the hand-written JSON-LD fragment of the SEO panel (`seo_metadata.schema_override`). The fragment is one schema.org node
 * that joins the page's `@graph`: a JSON object with an allowed `@type` (SD-06) and without its own `@context`. The same rules run in the
 * form field and when the row is written, so a fragment that is stored is always one the page can print.
 */
final readonly class SchemaOverrideParser
{
    /** Bytes of the UTF-8 text, the size the column documents (content.md: 32 KB). */
    public const int MAX_BYTES = 32768;

    public const int MAX_DEPTH = 8;

    /**
     * @return array<string, mixed>|null null for an empty input
     *
     * @throws InvalidArgumentException with a translation key of `seo_extra.schema_errors` as message
     */
    public function parse(?string $json): ?array
    {
        $json = trim((string) $json);

        if ($json === '') {
            return null;
        }

        if (strlen($json) > self::MAX_BYTES) {
            throw new InvalidArgumentException('too_long');
        }

        try {
            $decoded = json_decode($json, true, self::MAX_DEPTH, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('invalid_json');
        }

        if (! is_array($decoded) || array_is_list($decoded)) {
            throw new InvalidArgumentException('not_an_object');
        }

        if (! isset($decoded['@type']) || ! is_string($decoded['@type']) || trim($decoded['@type']) === '') {
            throw new InvalidArgumentException('missing_type');
        }

        if (! in_array($decoded['@type'], SchemaOverrideMerger::ALLOWED_TYPES, true)) {
            throw new InvalidArgumentException('type_not_allowed');
        }

        if (array_key_exists('@context', $decoded)) {
            throw new InvalidArgumentException('context_not_allowed');
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /**
     * The text shown in the form field for a stored fragment.
     *
     * @param  array<string, mixed>|null  $fragment
     */
    public function toText(?array $fragment): string
    {
        return $fragment === null || $fragment === [] ? '' : (string) json_encode($fragment, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
