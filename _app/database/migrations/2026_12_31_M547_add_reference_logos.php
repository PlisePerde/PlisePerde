<?php

declare(strict_types=1);

use App\Enums\CorporatePageKey;
use App\Models\GalleryGroup;
use App\Models\Media;
use App\Models\Page;
use App\Services\Cache\CacheVersions;
use App\Services\Content\GalleryGroupWriter;
use App\Services\Media\LibraryUpload;
use App\Services\Media\MediaFolders;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\Conversions\ConversionCollection;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;

/**
 * The reference logos of the owner (decision 17.12.2026, spec 098, ADR-0823), kept in database/seeders/data/references/: each logo
 * goes into the media screen's "Referanslar" folder, then the References page gets two reference groups (the gallery group structure)
 * that hold them. The title of a logo in every language is the brand's name; a European brand adds its country, written by intl in
 * the language ("Hunter Douglas — Hollanda"). The page draws the name strong and the country muted.
 *
 * Runs only where the References page exists and has no group yet (a new or a test database has none). Going back removes the groups,
 * their logos and the library copies.
 */
return new class extends Migration
{
    private const string DATA_FOLDER = 'seeders/data/references';

    private const string LIBRARY_FOLDER = 'Referanslar';

    private const string COUNTRY_SEPARATOR = ' — ';

    /** @var array<string, string> locale => group name */
    private const array EUROPE_NAMES = [
        'tr' => 'Avrupa Markaları İçin Üretim',
        'en' => 'Manufacturing for European Brands',
        'de' => 'Fertigung für europäische Marken',
        'fr' => 'Fabrication pour des marques européennes',
        'nl' => 'Productie voor Europese merken',
    ];

    /** @var array<string, string> locale => group name */
    private const array CORPORATE_NAMES = [
        'tr' => 'Kurumsal Müşteriler',
        'en' => 'Corporate Clients',
        'de' => 'Firmenkunden',
        'fr' => 'Clients entreprises',
        'nl' => 'Zakelijke klanten',
    ];

    /** @var array<string, array{string, string}> file => brand, ISO country */
    private const array EUROPE = [
        'hunter-douglas' => ['Hunter Douglas', 'NL'],
        'benthin' => ['Benthin', 'DE'],
        'mhz-hachtel' => ['MHZ Hachtel', 'DE'],
        'luxaflex' => ['Luxaflex', 'NL'],
        'neher' => ['Neher', 'DE'],
        'warema' => ['Warema', 'DE'],
        'erfal' => ['Erfal', 'DE'],
        'jysk' => ['JYSK', 'DK'],
        'kadeco' => ['Kadeco', 'DE'],
        'cosiflor' => ['Cosiflor', 'DE'],
    ];

    /** @var array<string, string> file => brand */
    private const array CORPORATE = [
        'turk-telekom' => 'Türk Telekom',
        'a101' => 'A101',
        'acibadem-saglik-grubu' => 'Acıbadem Sağlık Grubu',
        'amazon' => 'Amazon',
        'aselsan' => 'Aselsan',
        'bim' => 'BİM',
        'bol' => 'Bol',
        'enka' => 'Enka',
        'espressolab' => 'Espressolab',
        'garanti-bankasi' => 'Garanti Bankası',
        'gebze-belediyesi' => 'Gebze Belediyesi',
        'hepsiburada' => 'Hepsiburada',
        'honeywell' => 'Honeywell',
        'ikea' => 'IKEA',
        'istanbul-buyuksehir-belediyesi' => 'İstanbul Büyükşehir Belediyesi',
        'kocaeli-buyuksehir-belediyesi' => 'Kocaeli Büyükşehir Belediyesi',
        'maersk' => 'Maersk',
        'medipol' => 'Medipol',
        'medicana' => 'Medicana',
        'memorial' => 'Memorial',
        'migros' => 'Migros',
        'nevada-coffee' => 'Nevada Coffee',
        'opet' => 'Opet',
        'pegasus' => 'Pegasus',
        'pendik-belediyesi' => 'Pendik Belediyesi',
        'petkim' => 'Petkim',
        'san-deco' => 'San Deco',
        'socar' => 'Socar',
        'trendyol' => 'Trendyol',
        'tupras' => 'Tüpraş',
        'turkcell' => 'Turkcell',
        'turkish-airlines' => 'Turkish Airlines',
        'turkiye-is-bankasi' => 'Türkiye İş Bankası',
        'tuzla-belediyesi' => 'Tuzla Belediyesi',
        'vestel' => 'Vestel',
        'yildiz-teknik-universitesi' => 'Yıldız Teknik Üniversitesi',
    ];

    public function up(): void
    {
        $page = $this->page();

        if (! $page instanceof Page || GalleryGroup::query()->where('page_id', $page->id)->exists()) {
            return;
        }

        $locales = array_values(DB::table('locales')->orderBy('id')->pluck('code')->map(strval(...))->all());
        $europe = [];

        foreach (self::EUROPE as $file => [$brand, $country]) {
            $europe[$file] = array_combine($locales, array_map(static fn (string $locale): string => $brand.self::COUNTRY_SEPARATOR.(Locale::getDisplayRegion('-'.$country, $locale) ?: $country), $locales));
        }

        $corporate = array_map(static fn (string $brand): array => array_fill_keys($locales, $brand), self::CORPORATE);

        $this->group($page, self::EUROPE_NAMES, $europe, $locales);
        $this->group($page, self::CORPORATE_NAMES, $corporate, $locales);

        app(CacheVersions::class)->bumpAfterCommit(CacheVersions::PAGE, 'md');
    }

    public function down(): void
    {
        $page = $this->page();
        $files = array_map(static fn (string $file): string => $file.'.webp', [...array_keys(self::EUROPE), ...array_keys(self::CORPORATE)]);

        if ($page instanceof Page) {
            foreach (GalleryGroup::query()->where('page_id', $page->id)->get() as $group) {
                $group->getMedia(GalleryGroup::PICTURES_COLLECTION)->each->delete();
                $group->translations()->delete();
                $group->delete();
            }
        }

        foreach (Media::query()->whereIn('file_name', $files)->where('collection_name', '!=', GalleryGroup::PICTURES_COLLECTION)->get() as $media) {
            $owner = $media->model;
            $media->delete();
            $owner?->delete();
        }
    }

    private function page(): ?Page
    {
        $id = DB::table('corporate_pages')->where('corporate_key', CorporatePageKey::References->value)->value('page_id');

        return $id === null ? null : Page::query()->whereKey($id)->first();
    }

    /**
     * @param  array<string, string>  $names  locale => group name
     * @param  array<string, array<string, string>>  $logos  file => locale => title
     * @param  list<string>  $locales
     */
    private function group(Page $page, array $names, array $logos, array $locales): void
    {
        $translations = [];

        foreach ($locales as $locale) {
            $translations[$locale] = ['name' => $names[$locale] ?? $names['tr']];
        }

        $group = app(GalleryGroupWriter::class)->create($page, ['is_visible' => true], $translations);
        $order = [];

        foreach ($logos as $file => $titles) {
            $brand = explode(self::COUNTRY_SEPARATOR, $titles[$locales[0]])[0];
            $source = $this->library($file, $titles, array_fill_keys($locales, $brand));
            $copy = $source->copy($group, GalleryGroup::PICTURES_COLLECTION, (string) config('media-library.disk_name'), $file.'.webp');

            if (! $copy instanceof Media) {
                throw new LogicException('The media model must be '.Media::class.'.');
            }

            (new PerformConversionsJob(ConversionCollection::createForMedia($copy), $copy, true))->handle(app(FileManipulator::class));
            $order[] = $copy->id;
        }

        Media::setNewOrder($order);
    }

    /**
     * The logo in the media library, with its title and alternative text in every language.
     *
     * @param  array<string, string>  $titles
     * @param  array<string, string>  $alts
     */
    private function library(string $file, array $titles, array $alts): Media
    {
        // The library moves the file it is given; a copy keeps the one in the repository.
        $copy = sys_get_temp_dir().'/'.uniqid('reference-logo-', true).'.webp';
        copy(database_path(self::DATA_FOLDER.'/'.$file.'.webp'), $copy);

        $media = app(LibraryUpload::class)->store($copy, null, app(MediaFolders::class)->root(self::LIBRARY_FOLDER)->id, null, $file.'.webp', $file);
        $media->setCustomProperty('title', $titles);
        $media->setCustomProperty('alt', $alts);
        $media->save();

        (new PerformConversionsJob(ConversionCollection::createForMedia($media), $media, true))->handle(app(FileManipulator::class));

        return $media;
    }
};
