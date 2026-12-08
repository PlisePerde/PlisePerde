<?php

declare(strict_types=1);

namespace App\Services\Content\Texts;

use App\Models\Category;
use App\Models\Media;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Media\BulkMediaText;
use App\Services\Seo\SeoMetadataStore;
use App\Settings\AppearanceSettings;
use App\Settings\GeneralSettings;
use App\ValueObjects\SeoTarget;
use Illuminate\Support\Facades\DB;

/**
 * The short texts that were empty: category search fields, the announcement bar, category cover descriptions and the name shown
 * as the author. A field that already has a text is never touched.
 */
final readonly class SmallTexts
{
    private const string SOURCE_LOCALE = 'tr';

    public function __construct(private TextDocuments $documents, private SeoMetadataStore $seo, private SeoRows $rows, private BulkMediaText $mediaText, private AppearanceSettings $appearance, private GeneralSettings $general, private AuditLogger $audit) {}

    public function apply(User $actor, TextReport $report, bool $dryRun): void
    {
        /** @var array{category_seo: array<string, array<string, array<string, string>>>, announcement: array<string, string>, category_cover_alt: array<string, array<string, string>>, author: array{from: string, to: string}} $extras */
        $extras = $this->documents->load('extras');

        $this->categorySearchFields($extras['category_seo'], $report, $dryRun);
        $this->announcement($extras['announcement'], $actor, $report, $dryRun);
        $this->coverDescriptions($extras['category_cover_alt'], $report, $dryRun);
        $this->authorName($extras['author'], $actor, $report, $dryRun);
    }

    private function category(string $address): ?Category
    {
        $id = DB::table('slugs')->where('locale', self::SOURCE_LOCALE)->where('slug', $address)->value('category_id');

        return $id === null ? null : Category::query()->whereKey($id)->first();
    }

    /**
     * @param  array<string, array<string, array<string, string>>>  $texts
     */
    private function categorySearchFields(array $texts, TextReport $report, bool $dryRun): void
    {
        foreach ($texts as $address => $locales) {
            $category = $this->category($address);

            if (! $category instanceof Category) {
                $report->skipped("category {$address}: not found");

                continue;
            }

            $rows = $this->rows->of('category_id', $category->id);
            $changed = false;

            foreach ($locales as $locale => $fields) {
                $row = $rows[$locale] ?? SeoMetadataStore::DEFAULTS;
                $empty = array_filter($fields, static fn (string $name): bool => trim((string) ($row[$name] ?? '')) === '', ARRAY_FILTER_USE_KEY);

                if ($empty === []) {
                    $report->unchanged();

                    continue;
                }

                $rows[$locale] = $empty + $row;
                $changed = true;
                $report->written("category {$address} [{$locale}] search fields");
            }

            if ($changed && ! $dryRun) {
                $this->seo->save(SeoTarget::of($category), $rows);
            }
        }
    }

    /**
     * @param  array<string, string>  $texts
     */
    private function announcement(array $texts, User $actor, TextReport $report, bool $dryRun): void
    {
        $stored = $this->appearance->announcement_text;

        // Without a main-language text the shop has no announcement to translate.
        if (trim($stored[self::SOURCE_LOCALE] ?? '') === '') {
            return;
        }

        $missing = array_filter($texts, static fn (string $locale): bool => trim($stored[$locale] ?? '') === '', ARRAY_FILTER_USE_KEY);

        if ($missing === []) {
            $report->unchanged();

            return;
        }

        foreach (array_keys($missing) as $locale) {
            $report->written("announcement [{$locale}]");
        }

        if (! $dryRun) {
            $this->appearance->announcement_text = $missing + $stored;
            $this->appearance->save();
            $this->audit->record('settings', 'announcement_translated', 'Announcement translated', ['locales' => array_keys($missing)], null, $actor);
        }
    }

    /**
     * @param  array<string, array<string, string>>  $texts
     */
    private function coverDescriptions(array $texts, TextReport $report, bool $dryRun): void
    {
        foreach ($texts as $address => $alt) {
            $media = $this->category($address)?->getFirstMedia(Category::COVER_COLLECTION);

            if (! $media instanceof Media) {
                $report->skipped("category {$address}: no cover picture");

                continue;
            }

            $stored = $media->getCustomProperty('alt');
            $stored = is_array($stored) ? $stored : [];
            $missing = array_filter($alt, static fn (string $locale): bool => trim((string) ($stored[$locale] ?? '')) === '', ARRAY_FILTER_USE_KEY);

            if ($missing === []) {
                $report->unchanged();

                continue;
            }

            $report->written("category {$address} cover description");

            if (! $dryRun) {
                $this->mediaText->apply([$media], $missing, []);
            }
        }
    }

    /**
     * @param  array{from: string, to: string}  $author
     */
    private function authorName(array $author, User $actor, TextReport $report, bool $dryRun): void
    {
        $users = User::query()->where('name', $author['from'])->get();

        foreach ($users as $user) {
            $name = str_replace(':brand', $this->general->brand_name, $author['to']);
            $report->written("author name: {$name}");

            if (! $dryRun) {
                $user->forceFill(['name' => $name])->save();
                $this->audit->record('content', 'author_renamed', 'Author display name changed', ['author' => $user->public_id], $user, $actor);
            }
        }
    }
}
