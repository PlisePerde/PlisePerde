<?php

declare(strict_types=1);

use App\Models\Media;
use App\Services\Cache\CacheVersions;
use App\Services\Catalog\Listing\ListingCatalog;
use App\Services\Media\LibraryUpload;
use App\Services\Media\MediaFolders;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\Conversions\ConversionCollection;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;

/**
 * The owner's default pictures (decision 17.12.2026, ADR-0822), kept in database/seeders/data/default-pictures/: the product one in
 * the media screen's "Ürünler" folder, the category one in "Kategoriler", both under readable names in `/media/library/`. Their ids
 * fill the catalog settings added by the settings migration M130.
 *
 * Runs only where a catalog exists (a new or a test database has no product) and leaves a setting someone already chose alone.
 * Going back removes the two pictures and empties the settings.
 */
return new class extends Migration
{
    private const string DATA_FOLDER = 'seeders/data/default-pictures';

    /** @var array<string, array{file: string, folder: string}> setting name => picture and media screen folder */
    private const array PICTURES = [
        'default_product_media_id' => ['file' => 'varsayilan-urun-gorseli.webp', 'folder' => 'Ürünler'],
        'default_category_media_id' => ['file' => 'varsayilan-kategori-gorseli.webp', 'folder' => 'Kategoriler'],
    ];

    public function up(): void
    {
        if (! DB::table('products')->exists()) {
            return;
        }

        foreach (self::PICTURES as $setting => $picture) {
            if ($this->current($setting) !== null) {
                continue;
            }

            $this->store($setting, $picture['file'], $picture['folder']);
        }

        app(CacheVersions::class)->bumpAfterCommit(CacheVersions::PAGE, ListingCatalog::CACHE_GROUP, 'jsonld', 'feed');
    }

    public function down(): void
    {
        foreach (array_keys(self::PICTURES) as $setting) {
            $id = $this->current($setting);
            $media = $id === null ? null : Media::query()->find($id);

            if ($media instanceof Media && in_array($media->file_name, array_column(self::PICTURES, 'file'), true)) {
                $owner = $media->model;
                $media->delete();
                $owner?->delete();
            }

            $this->write($setting, null);
        }
    }

    private function store(string $setting, string $file, string $folder): void
    {
        // The library moves the file it is given; a copy keeps the one in the repository.
        $copy = sys_get_temp_dir().'/'.uniqid('default-picture-', true).'.webp';
        copy(database_path(self::DATA_FOLDER.'/'.$file), $copy);

        $media = app(LibraryUpload::class)->store($copy, null, app(MediaFolders::class)->root($folder)->id, null, $file, pathinfo($file, PATHINFO_FILENAME));

        // The small versions are made now: a picture without them is not shown, and no queue worker may be running yet.
        (new PerformConversionsJob(ConversionCollection::createForMedia($media), $media, true))->handle(app(FileManipulator::class));

        $this->write($setting, $media->id);
    }

    private function current(string $setting): ?int
    {
        $payload = DB::table('settings')->where('group', 'catalog')->where('name', $setting)->value('payload');
        $id = is_string($payload) ? json_decode($payload, true) : null;

        return is_int($id) ? $id : null;
    }

    private function write(string $setting, ?int $id): void
    {
        DB::table('settings')->where('group', 'catalog')->where('name', $setting)->update(['payload' => json_encode($id), 'updated_at' => now()]);
    }
};
