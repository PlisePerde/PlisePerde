<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Text written before the rich text editor existed is plain: lines, with a blank line between paragraphs (ADR-0719). Fields that
 * are edited with the editor now hold HTML, so this data step wraps every plain value in paragraphs: the text is escaped, a blank
 * line ends a paragraph and a single line break becomes a break tag. A value that already holds markup is left alone, so running it
 * twice changes nothing. Fields: product, category, option and option group texts, FAQ answers, quality item descriptions, author
 * biographies, draft legal texts, and the paragraph, FAQ answer and image text blocks of pages, posts, the home page and products.
 *
 * Not touched on purpose: legal texts that are in review, approved, published or retired (their words and hash are what a lawyer or a
 * customer saw; the database refuses the change for the last two), and the block document version (`content_version` stays 1: the
 * block layout is unchanged and nothing reads the number). A value whose HTML would not fit its column stays plain. The read path
 * upgrades plain text the same way, so a value left plain still shows as paragraphs.
 *
 * Data step only. The rollback turns values that hold nothing but paragraphs and line breaks back into plain text; a value the editor
 * saved with real formatting (bold, links, lists) is kept as it is, and a value edited after this step that holds only paragraphs
 * is turned back into plain text too, with no words lost.
 */
return new class extends Migration
{
    private const string MARKUP = '~<(?:/?(?:p|br|strong|b|em|i|u|s|sub|sup|small|mark|code|pre|blockquote|hr|h2|h3|h4|ul|ol|li|a|table|thead|tbody|tr|th|td|details|summary|div|span|script|style|img|iframe)\b|!--)~i';

    /** @var array<string, array<string, int|null>> table => column => most characters the column holds (null: TEXT) */
    private const array COLUMNS = [
        'product_translations' => ['short_description' => null, 'description' => null, 'safety_warning' => null, 'limitations' => null],
        'category_translations' => ['description' => null, 'lower_text' => null],
        'option_translations' => ['description' => null, 'care_text' => 1000, 'measuring_text' => null],
        'option_group_translations' => ['help_text' => null],
        'faq_translations' => ['answer' => null],
        'quality_checklist_items' => ['description' => 500],
        'author_profiles' => ['bio' => 600],
    ];

    /** Tables whose `content_blocks` column holds a block document. */
    private const array BLOCK_TABLES = ['page_translations', 'post_translations', 'product_translations'];

    public function up(): void
    {
        $this->walk(fn (string $value, ?int $limit): ?string => $this->wrap($value, $limit));
    }

    public function down(): void
    {
        $this->walk(fn (string $value, ?int $limit): ?string => $this->unwrap($value));
    }

    /**
     * @param  callable(string, int|null): (string|null)  $convert  the new value, or null when the value stays as it is
     */
    private function walk(callable $convert): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column => $limit) {
                $this->convertColumn($table, $column, $limit, $convert);
            }
        }

        $this->convertLegalDrafts($convert);

        foreach (self::BLOCK_TABLES as $table) {
            $this->convertBlocks($table, $convert);
        }
    }

    /**
     * @param  callable(string, int|null): (string|null)  $convert
     */
    private function convertColumn(string $table, string $column, ?int $limit, callable $convert): void
    {
        DB::table($table)->whereNotNull($column)->orderBy('id')->select(['id', $column])->chunkById(200, function ($rows) use ($table, $column, $limit, $convert): void {
            foreach ($rows as $row) {
                $new = $convert((string) $row->{$column}, $limit);

                if ($new !== null) {
                    DB::table($table)->where('id', $row->id)->update([$column => $new]);
                }
            }
        });
    }

    /**
     * @param  callable(string, int|null): (string|null)  $convert
     */
    private function convertLegalDrafts(callable $convert): void
    {
        DB::table('legal_document_versions')->where('status', 'draft')->orderBy('id')->select(['id', 'body'])->chunkById(200, function ($rows) use ($convert): void {
            foreach ($rows as $row) {
                $new = $convert((string) $row->body, null);

                if ($new !== null) {
                    DB::table('legal_document_versions')->where('id', $row->id)->update(['body' => $new, 'content_hash' => hash('sha256', $new)]);
                }
            }
        });
    }

    /**
     * @param  callable(string, int|null): (string|null)  $convert
     */
    private function convertBlocks(string $table, callable $convert): void
    {
        DB::table($table)->whereNotNull('content_blocks')->orderBy('id')->select(['id', 'content_blocks'])->chunkById(100, function ($rows) use ($table, $convert): void {
            foreach ($rows as $row) {
                $document = json_decode((string) $row->content_blocks, true);

                if (! is_array($document) || ! is_array($document['blocks'] ?? null)) {
                    continue;
                }

                $changed = false;

                foreach ($document['blocks'] as $index => $block) {
                    if (! is_array($block)) {
                        continue;
                    }

                    $document['blocks'][$index] = $this->convertBlock($block, $convert, $changed);
                }

                if ($changed) {
                    DB::table($table)->where('id', $row->id)->update(['content_blocks' => json_encode($document, JSON_THROW_ON_ERROR)]);
                }
            }
        });
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  callable(string, int|null): (string|null)  $convert
     * @return array<string, mixed>
     */
    private function convertBlock(array $block, callable $convert, bool &$changed): array
    {
        $type = $block['type'] ?? null;

        if (in_array($type, ['paragraph', 'image_text'], true) && is_string($block['text'] ?? null)) {
            $new = $convert($block['text'], null);

            if ($new !== null) {
                $block['text'] = $new;
                $changed = true;
            }
        }

        if ($type === 'faq' && is_array($block['items'] ?? null)) {
            foreach ($block['items'] as $index => $item) {
                if (is_array($item) && is_string($item['answer'] ?? null) && ($new = $convert($item['answer'], null)) !== null) {
                    $block['items'][$index]['answer'] = $new;
                    $changed = true;
                }
            }
        }

        return $block;
    }

    private function wrap(string $value, ?int $limit): ?string
    {
        $text = trim($value);

        if ($text === '' || preg_match(self::MARKUP, $text) === 1) {
            return null;
        }

        $paragraphs = preg_split('/\R{2,}/u', $text) ?: [];
        $html = implode('', array_map(static fn (string $paragraph): string => '<p>'.nl2br(htmlspecialchars(trim($paragraph), ENT_QUOTES | ENT_SUBSTITUTE), false).'</p>', $paragraphs));

        return $limit !== null && mb_strlen($html) > $limit ? null : $html;
    }

    private function unwrap(string $value): ?string
    {
        if (preg_match('~^<p>(.*)</p>$~s', trim($value), $match) !== 1) {
            return null;
        }

        $paragraphs = explode('</p><p>', $match[1]);
        $plain = [];

        foreach ($paragraphs as $paragraph) {
            $withoutBreaks = (string) preg_replace('~<br\s*/?>(\R)?~i', "\n", $paragraph);

            if (str_contains($withoutBreaks, '<')) {
                return null;
            }

            $plain[] = html_entity_decode($withoutBreaks, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return implode("\n\n", $plain);
    }
};
