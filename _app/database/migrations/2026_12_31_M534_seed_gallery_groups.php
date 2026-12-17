<?php

declare(strict_types=1);

use App\Models\GalleryGroup;
use App\Models\Media;
use App\Services\Media\BulkMediaText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\Conversions\ConversionCollection;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;

/**
 * The first picture groups of the gallery page (spec 095, owner's decision 16.12.2026): "Plise Perde", "Honeycomb Plise Perde" and
 * "Düet Perde", with the owner's pictures and their alt text in every language, kept in database/seeders/data/gallery/. The pictures
 * land in the readable folder `gallery/` under the group's name and a number (plise-perde-1.webp) and are filed in the media
 * screen's "Galeri" folder.
 *
 * Runs only where the gallery page exists and has no group yet, so groups a person already made are never touched. Going back removes
 * the groups (their pictures go with them).
 */
return new class extends Migration
{
    private const string DATA_FOLDER = 'seeders/data/gallery';

    public function up(): void
    {
        $pageId = DB::table('corporate_pages')->where('corporate_key', 'gallery')->value('page_id');

        if ($pageId === null || DB::table('gallery_groups')->where('page_id', $pageId)->exists()) {
            return;
        }

        $data = json_decode((string) file_get_contents(database_path(self::DATA_FOLDER.'/gallery.json')), true, 512, JSON_THROW_ON_ERROR);
        $locales = array_values(array_map(strval(...), DB::table('locales')->pluck('code')->all()));

        foreach ($data['groups'] as $position => $group) {
            $this->addGroup((int) $pageId, $position + 1, $group, $locales);
        }
    }

    public function down(): void
    {
        $pageId = DB::table('corporate_pages')->where('corporate_key', 'gallery')->value('page_id');

        GalleryGroup::query()->where('page_id', $pageId)->get()->each->delete();
    }

    /**
     * @param  array{name: array<string, string>, pictures: list<array{file: string, alt: array<string, string>}>}  $group
     * @param  list<string>  $locales
     */
    private function addGroup(int $pageId, int $sortOrder, array $group, array $locales): void
    {
        $record = GalleryGroup::query()->create(['page_id' => $pageId, 'sort_order' => $sortOrder, 'is_visible' => true]);

        foreach ($locales as $locale) {
            if (isset($group['name'][$locale])) {
                $record->setTranslation($locale, ['name' => $group['name'][$locale]]);
            }
        }

        foreach ($group['pictures'] as $picture) {
            $media = $record->addMedia(database_path(self::DATA_FOLDER.'/'.$picture['file']))
                ->preservingOriginal()
                ->usingFileName(basename($picture['file']))
                ->usingName(pathinfo($picture['file'], PATHINFO_FILENAME))
                ->withCustomProperties(['alt' => array_intersect_key($picture['alt'], array_flip($locales))])
                ->toMediaCollection(GalleryGroup::PICTURES_COLLECTION);

            assert($media instanceof Media);
            $media->forceFill(['alt_text_source' => BulkMediaText::SOURCE_MANUAL])->save();

            // The small versions are made now: a picture without them is not shown, and no queue worker may be running yet.
            (new PerformConversionsJob(ConversionCollection::createForMedia($media), $media, true))->handle(app(FileManipulator::class));
        }
    }
};
