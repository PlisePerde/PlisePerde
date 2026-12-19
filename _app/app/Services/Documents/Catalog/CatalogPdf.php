<?php

declare(strict_types=1);

namespace App\Services\Documents\Catalog;

use App\Enums\FabricEdge;
use App\Models\CatalogPage;
use App\Models\Media;
use App\Services\Cart\FabricSamples;
use App\Services\Content\CatalogBook;
use App\Services\Content\CatalogPages;
use App\Services\Documents\DocumentIdentity;
use App\Services\Documents\PdfFactory;
use App\Services\Localization\Locales;
use App\Services\Operations\MemoryLimit;
use App\Services\Routing\ContentUrl;
use App\Services\Store\SamplePage;
use App\Settings\ContactSettings;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * The printed fabric catalogue (spec 112, ADR-0856): A4, one file per catalogue and language, drawn from the same book the page shows.
 * The file is kept under a name that carries a fingerprint of everything printed on it, so a changed fabric, photo, text or phone number
 * makes a new file and an unchanged catalogue is never drawn twice. It states no price: a printed price goes stale.
 */
final readonly class CatalogPdf
{
    /** Raised when the layout of the document changes, so the stored files are drawn again. */
    private const int LAYOUT = 3;

    private const string DISK = 'local';

    private const string FOLDER = 'catalogues';

    private const int LOCK_SECONDS = 120;

    private const int WAIT_SECONDS = 60;

    /** A series of more than one row opens a page of its own; shorter ones share a page with the order section. */
    private const int COLUMNS = 5;

    /** The folds on one leaf, which set its height: rows of a long series, series that share a page, and a catalogue of one short series. */
    private const array PLEATS = ['rows' => 15, 'shared' => 15, 'single' => 22];

    public function __construct(
        private CatalogBook $books,
        private CatalogPages $catalogs,
        private CatalogLeafPicture $pictures,
        private PdfFactory $pdf,
        private DocumentIdentity $identity,
        private ContactSettings $contact,
        private ContentUrl $urls,
        private SamplePage $samples,
        private FabricSamples $fabricSamples,
        private Locales $locales,
    ) {}

    /**
     * The bytes of a catalogue in a language, or null while it has no fabric there.
     */
    public function bytes(CatalogPage $catalog, string $locale): ?string
    {
        $path = $this->ensure($catalog, $locale);

        return $path === null ? null : $this->disk()->get($path);
    }

    /**
     * Draws every published catalogue that has no current file.
     *
     * @return list<string> the files written
     */
    public function refresh(): array
    {
        $written = [];

        foreach ($this->locales->codes() as $locale) {
            foreach ($this->catalogs->published($locale) as $catalog) {
                $before = $this->disk()->files($this->folder($catalog, $locale));
                $path = $this->ensure($catalog, $locale);

                if ($path !== null && ! in_array($path, $before, true)) {
                    $written[] = $path;
                }
            }
        }

        return $written;
    }

    private function ensure(CatalogPage $catalog, string $locale): ?string
    {
        $book = $this->books->for($catalog, $locale);

        if ($book === null) {
            return null;
        }

        $data = $this->data($book, $locale);
        $path = $this->folder($catalog, $locale).'/'.hash('xxh128', json_encode([self::LAYOUT, $data, $book], JSON_THROW_ON_ERROR)).'.pdf';

        if ($this->disk()->exists($path)) {
            return $path;
        }

        // Two visitors who ask at once get one drawing: the second waits and finds the file.
        return Cache::lock('catalogue-pdf:'.$catalog->id.':'.$locale, self::LOCK_SECONDS)->block(self::WAIT_SECONDS, function () use ($path, $data, $book, $locale): string {
            if (! $this->disk()->exists($path)) {
                $this->disk()->put($path, $this->pdf->render($this->html($data, $book, $locale), pageNumberLocale: $locale));
                $this->disk()->delete(array_values(array_diff($this->disk()->files(dirname($path)), [$path])));
            }

            return $path;
        });
    }

    /**
     * What the document prints besides the book.
     *
     * @param  array<string, mixed>  $book
     * @return array<string, mixed>
     */
    private function data(array $book, string $locale): array
    {
        return [
            'identity' => $this->identity->for($locale),
            'phone' => $this->contact->phone_display,
            'email' => $this->contact->email,
            'home' => $this->urls->absolute('', $locale),
            'samples' => $this->samples->url($locale),
            'sampleLimit' => $this->fabricSamples->maxPerOrder(),
            'texts' => __('catalogue', [], $locale),
            'url' => $book['url'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $book
     */
    private function html(array $data, array $book, string $locale): string
    {
        app(MemoryLimit::class)->atLeast(config()->string('documents.pdf_memory_limit'));

        $ids = [$book['coverMediaId']];

        foreach ($book['series'] as $series) {
            array_push($ids, $series['mediaId'], ...array_column($series['fabrics'], 'mediaId'));
        }

        $files = Media::query()->whereKey(array_filter($ids))->get()->mapWithKeys(static fn (Media $media): array => [$media->id => $media->getPath()])->all();
        $encode = static fn (?string $jpeg): ?string => $jpeg === null ? null : 'data:image/jpeg;base64,'.base64_encode($jpeg);

        foreach ($book['series'] as $index => $series) {
            $isLong = count($series['fabrics']) > self::COLUMNS;
            $pleats = self::PLEATS[$isLong ? 'rows' : (count($book['series']) > 1 ? 'shared' : 'single')];
            $book['series'][$index]['isLong'] = $isLong;
            $book['series'][$index]['picture'] = isset($files[$series['mediaId']]) ? $encode($this->pictures->photo($files[$series['mediaId']], 800, 500)) : null;

            foreach ($series['fabrics'] as $place => $fabric) {
                $book['series'][$index]['fabrics'][$place]['picture'] = $encode($this->pictures->leaf($fabric['hex'], FabricEdge::from($series['edge']), $files[$fabric['mediaId']] ?? null, $fabric['crop'], $pleats));
            }
        }

        $cover = isset($files[$book['coverMediaId']]) ? $encode($this->pictures->photo($files[$book['coverMediaId']], 1200, 900)) : null;

        return view('pdf.catalogue', [...$data, 'book' => $book, 'cover' => $cover, 'columns' => self::COLUMNS, 'locale' => $locale])->render();
    }

    private function folder(CatalogPage $catalog, string $locale): string
    {
        return self::FOLDER.'/'.$catalog->id.'/'.$locale;
    }

    private function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }
}
