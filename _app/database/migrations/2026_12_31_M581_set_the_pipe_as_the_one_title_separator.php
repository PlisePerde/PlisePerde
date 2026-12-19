<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Seo\TitleSeparator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * One title separator for the whole shop (ADR-0848, user decision 18.12.2026): the pipe, in every language. The shop-wide title
 * template of every language becomes "{title} | {brand}", a template by page type that set its parts apart with a dash, a middle dot
 * or a guillemet takes the pipe, and a meta title an editor ended with the brand after another separator ("Sözleşme - Plise Perde")
 * takes the pipe before the brand. The wording of a title an editor wrote is kept: only the separator before the brand changes.
 */
return new class extends Migration
{
    private const string TEMPLATE = '{title} | {brand}';

    public function up(): void
    {
        $locales = DB::table('locales')->pluck('code')->all();
        $this->setting('title_template', array_fill_keys($locales, self::TEMPLATE));

        $typed = json_decode((string) DB::table('settings')->where('group', 'seo')->where('name', 'page_type_title_templates')->value('payload'), true);

        if (is_array($typed) && $typed !== []) {
            $this->setting('page_type_title_templates', array_map(static fn (mixed $templates): mixed => is_array($templates) ? array_map(self::piped(...), $templates) : self::piped($templates), $typed));
        }

        $brand = json_decode((string) DB::table('settings')->where('group', 'general')->where('name', 'brand_name')->value('payload'), true);

        if (is_string($brand) && trim($brand) !== '') {
            DB::table('seo_metadata')->whereNotNull('meta_title')->orderBy('id')->select(['id', 'locale', 'meta_title'])->each(static function (object $row) use ($brand): void {
                $title = TitleSeparator::normalised((string) $row->meta_title, $brand, (string) $row->locale);

                if ($title !== $row->meta_title) {
                    DB::table('seo_metadata')->where('id', $row->id)->update(['meta_title' => $title, 'updated_at' => now()]);
                }
            });
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: a separator is not set back to a dash. */
    public function down(): void {}

    private static function piped(mixed $template): mixed
    {
        return is_string($template) ? trim((string) preg_replace('/\s*[-\x{2013}\x{2014}\x{00B7}\x{00BB}]\s+(?=\{)|\s+[-\x{2013}\x{2014}\x{00B7}\x{00BB}]\s*(?=\{)/u', TitleSeparator::GLUE, $template)) : $template;
    }

    /**
     * @param  array<mixed>  $payload
     */
    private function setting(string $name, array $payload): void
    {
        DB::table('settings')->where('group', 'seo')->where('name', $name)->update(['payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'updated_at' => now()]);
    }
};
