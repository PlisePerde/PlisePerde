<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Media;
use App\Models\SeoMetadata;
use App\Services\Localization\Locales;
use App\Services\Media\MediaUsage;
use App\ValueObjects\SeoTarget;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Writes the SEO panel's state: one `seo_metadata` row per target and language. A language whose fields are all empty
 * and default has no row at all (the page then inherits everything).
 */
final readonly class SeoMetadataStore
{
    /** @var array<string, mixed> field => value of an untouched row */
    public const array DEFAULTS = [
        'meta_title' => null, 'meta_description' => null, 'canonical_override' => null, 'og_title' => null, 'og_description' => null,
        'twitter_card' => null, 'twitter_title' => null, 'twitter_description' => null, 'twitter_media_id' => null, 'og_media_id' => null, 'schema_override' => null, 'faq' => null, 'robots_index' => true, 'robots_follow' => true, 'robots_nosnippet' => false, 'robots_max_snippet' => null,
        'robots_noarchive' => false, 'include_in_sitemap' => true, 'markdown_mirror_enabled' => true, 'include_in_llms_txt' => true, 'focus_keyword' => null,
    ];

    /** The media_usages field a social picture is registered under. */
    public const string MEDIA_FIELD = 'og_media_id';

    /** @var list<string> */
    private const array TWITTER_CARDS = ['summary', 'summary_large_image'];

    public const int MAX_QUESTIONS = 20;

    public const int MAX_QUESTION_LENGTH = 500;

    public const int MAX_ANSWER_LENGTH = 5000;

    public function __construct(private Locales $locales, private SchemaOverrideParser $schemas, private MediaUsage $usage, private CanonicalTargets $canonicals, private SeoChangeLog $changes) {}

    /**
     * @param  array<string, mixed>  $byLocale  language code => field => value
     */
    public function save(SeoTarget $target, array $byLocale): void
    {
        // Every language is validated and written in one transaction: a JSON-LD error in a later language leaves no half-saved earlier ones.
        DB::transaction(function () use ($target, $byLocale): void {
            foreach ($this->locales->active() as $locale) {
                $fields = $this->normalise($target, (array) ($byLocale[$locale->code] ?? []), $locale->code);
                $row = SeoMetadata::query()->where($target->column, $target->value)->where('locale', $locale->code)->first();
                $this->changes->record($target, $locale->code, $row instanceof SeoMetadata ? array_intersect_key($row->attributesToArray(), self::DEFAULTS) + self::DEFAULTS : self::DEFAULTS, $fields, $row);

                if ($fields === self::DEFAULTS) {
                    // Deleted through the model: a row going back to the defaults is a change the caches must hear about (SEO-41).
                    if ($row instanceof SeoMetadata) {
                        $this->usage->sync($row, self::MEDIA_FIELD, []);
                        $row->delete();
                    }

                    continue;
                }

                if (! $row instanceof SeoMetadata) {
                    $row = new SeoMetadata;
                    $row->setAttribute($target->column, $target->value);
                    $row->setAttribute('locale', $locale->code);
                }

                $row->fill($fields)->save();
                // The reverse index the media library reads, so a social picture in use cannot be binned or deleted (ICR-46, DBC-31).
                $this->usage->sync($row, self::MEDIA_FIELD, $row->og_media_id === null ? [] : [$row->og_media_id]);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     *
     * @throws ValidationException when the JSON-LD fragment cannot be printed on a page or the canonical target is not allowed
     */
    private function normalise(SeoTarget $target, array $input, string $locale): array
    {
        $fields = [];

        foreach (self::DEFAULTS as $name => $default) {
            $value = $input[$name] ?? $default;

            $fields[$name] = match (true) {
                is_bool($default) => (bool) $value,
                $name === 'robots_max_snippet' => is_numeric($value) ? (int) $value : null,
                $name === 'og_media_id', $name === 'twitter_media_id' => is_numeric($value) && Media::query()->whereKey((int) $value)->notTrashed()->where('mime_type', 'like', 'image/%')->exists() ? (int) $value : null,
                $name === 'canonical_override' => $this->canonical($value, $locale, $target),
                $name === 'faq' => $this->questions($value),
                $name === 'twitter_card' => is_string($value) && in_array($value, self::TWITTER_CARDS, true) ? $value : null,
                $name === 'schema_override' => $this->fragment($value, $locale),
                default => is_string($value) && trim($value) !== '' ? trim($value) : null,
            };
        }

        return $fields;
    }

    /**
     * @throws ValidationException when the address is not this shop's indexable page in the same language (SEO-18)
     */
    private function canonical(mixed $value, string $locale, SeoTarget $target): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $url = trim($value);

        if (! $this->canonicals->isValid($url, $locale, $target)) {
            throw ValidationException::withMessages(['seo.'.$locale.'.canonical_override' => (string) __('seo_extra.canonical_invalid')]);
        }

        return $url;
    }

    /**
     * Complete question and answer pairs as plain text, in the editor's order.
     *
     * @return list<array{question: string, answer: string}>|null
     */
    private function questions(mixed $value): ?array
    {
        $items = [];

        foreach (is_array($value) ? $value : [] as $item) {
            $question = is_array($item) && is_string($item['question'] ?? null) ? trim(strip_tags($item['question'])) : '';
            $answer = is_array($item) && is_string($item['answer'] ?? null) ? trim(strip_tags($item['answer'])) : '';

            if ($question !== '' && $answer !== '') {
                $items[] = ['question' => mb_substr($question, 0, self::MAX_QUESTION_LENGTH), 'answer' => mb_substr($answer, 0, self::MAX_ANSWER_LENGTH)];
            }
        }

        return $items === [] ? null : array_slice($items, 0, self::MAX_QUESTIONS);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fragment(mixed $value, string $locale): ?array
    {
        if (is_array($value)) {
            return $value === [] ? null : $value;
        }

        try {
            return $this->schemas->parse(is_string($value) ? $value : null);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['seo.'.$locale.'.schema_override' => (string) __('seo_extra.schema_errors.'.$exception->getMessage())]);
        }
    }
}
