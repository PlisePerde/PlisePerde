<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\RichText;
use App\Services\Routing\ContentUrl;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Spec 096, G2 (owner's decision 16.12.2026): the lower text of the plain pleated blind category names five pages without
 * linking them: heat-insulated pleated blinds, between-glass pleated blinds, pleated blinds for glass balconies, the pleated
 * blind versus blackout curtain comparison and the price calculator. In every language the very words already written become
 * the link; no word changes. A phrase is linked only while its sentence still reads as written (a linked sentence no longer
 * does), so an editor's own change is never overwritten and a second run changes nothing. Every category text is then cleaned again, which drops
 * rel="noopener noreferrer" from links inside the site (RichText keeps it for other websites only).
 */
return new class extends Migration
{
    /** The Turkish address the category is found by: ids differ between databases, addresses do not. */
    private const string PLAIN = 'duz-plise-perde';

    /**
     * Turkish page address => locale => [the sentence as written, the words in it that become the link].
     *
     * @var array<string, array<string, array{0: string, 1: string}>>
     */
    private const array MENTIONS = [
        'isi-yalitimli-plise-perde' => [
            'tr' => ['ayrıntı için ısı yalıtımlı plise sayfasına bakın', 'ısı yalıtımlı plise'],
            'en' => ['see the heat-insulated pleated blind page for details', 'heat-insulated pleated blind'],
            'de' => ['Details finden Sie auf der Seite zu wärmedämmenden Plissees', 'wärmedämmenden Plissees'],
            'fr' => ['voyez la page des stores plissés isolants thermiques', 'stores plissés isolants thermiques'],
            'nl' => ['zie voor details de pagina over isolerende plisségordijnen', 'isolerende plisségordijnen'],
        ],
        'cift-cam-arasi-plise-perde' => [
            'tr' => ['bu uygulama için çift cam arası plise perde bilgisini inceleyin', 'çift cam arası plise perde'],
            'en' => ['read the information on between-glass pleated blinds', 'between-glass pleated blinds'],
            'de' => ['lesen Sie die Informationen zu Plissees zwischen den Scheiben', 'Plissees zwischen den Scheiben'],
            'fr' => ['consultez les informations sur le store plissé entre vitrages', 'store plissé entre vitrages'],
            'nl' => ['lees hiervoor de informatie over plisségordijnen tussen dubbel glas', 'plisségordijnen tussen dubbel glas'],
        ],
        'cam-balkon-icin-plise-perde' => [
            'tr' => ['ayrıntılar cam balkon için plise perde yazısındadır', 'cam balkon için plise perde'],
            'en' => ['the details are in the article on pleated blinds for glass balconies', 'pleated blinds for glass balconies'],
            'de' => ['Einzelheiten stehen im Beitrag zu Plissees für Glasbalkone', 'Plissees für Glasbalkone'],
            'fr' => ['les détails figurent dans l’article sur le store plissé pour balcon vitré', 'store plissé pour balcon vitré'],
            'nl' => ['de details staan in het artikel over plisségordijnen voor een glazen balkon', 'plisségordijnen voor een glazen balkon'],
        ],
        'plise-perde-vs-karartma-perde' => [
            'tr' => ['Ayrıntı için plise perde ve karartma perdesi sayfası kullanılabilir', 'plise perde ve karartma perdesi'],
            'en' => ['For details, you can use the page on pleated blinds versus blackout blinds', 'pleated blinds versus blackout blinds'],
            'de' => ['Einzelheiten finden Sie auf der Seite zum Vergleich von Plissee und Verdunkelungsvorhang', 'Vergleich von Plissee und Verdunkelungsvorhang'],
            'fr' => ['vous pouvez consulter la page sur le store plissé et le rideau occultant', 'store plissé et le rideau occultant'],
            'nl' => ['Voor details kunt u de pagina over plisségordijn en verduisterend gordijn gebruiken', 'plisségordijn en verduisterend gordijn'],
        ],
        'plise-perde-fiyat-hesaplama' => [
            'tr' => ['Hesaplama mantığı için plise perde fiyat hesaplama sayfasına bakın', 'plise perde fiyat hesaplama'],
            'en' => ['For the calculation logic, see the pleated blind price calculator page', 'pleated blind price calculator'],
            'de' => ['Zur Berechnungslogik lesen Sie die Seite zur Preisberechnung von Plissees', 'Preisberechnung von Plissees'],
            'fr' => ['Pour la logique du calcul, consultez la page de calcul du prix des stores plissés', 'calcul du prix des stores plissés'],
            'nl' => ['Hoe de berekening werkt, leest u op de pagina over de prijscalculator voor plisségordijnen', 'prijscalculator voor plisségordijnen'],
        ],
    ];

    public function up(): void
    {
        $plainId = DB::table('slugs')->where('locale', 'tr')->where('slug', self::PLAIN)->value('category_id');

        if (is_int($plainId)) {
            $this->linkMentions($plainId);
        }

        DB::table('category_translations')->whereNotNull('lower_text')->orderBy('id')->each(static function (object $row): void {
            $clean = RichText::store($row->lower_text);

            if ($clean !== $row->lower_text) {
                DB::table('category_translations')->where('id', $row->id)->update(['lower_text' => $clean]);
            }
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    private function linkMentions(int $categoryId): void
    {
        foreach (DB::table('category_translations')->where('category_id', $categoryId)->get(['id', 'locale', 'lower_text']) as $row) {
            $text = (string) $row->lower_text;

            foreach (self::MENTIONS as $page => $locales) {
                if (! isset($locales[$row->locale])) {
                    continue;
                }

                [$sentence, $words] = $locales[$row->locale];
                $url = $this->url($page, $row->locale);

                if ($url === null || substr_count($text, $sentence) !== 1) {
                    continue;
                }

                $text = str_replace($sentence, str_replace($words, '<a href="'.$url.'">'.$words.'</a>', $sentence), $text);
            }

            if ($text !== $row->lower_text) {
                DB::table('category_translations')->where('id', $row->id)->update(['lower_text' => $text]);
            }
        }
    }

    private function url(string $turkishSlug, string $locale): ?string
    {
        $target = DB::table('slugs')->where('locale', 'tr')->where('slug', $turkishSlug)->first(['page_id', 'post_id']);

        if ($target === null) {
            return null;
        }

        $slug = DB::table('slugs')->where('locale', $locale)
            ->where($target->page_id !== null ? 'page_id' : 'post_id', $target->page_id ?? $target->post_id)
            ->value('slug');

        return is_string($slug) ? app(ContentUrl::class)->path($slug, $locale) : null;
    }

    public function down(): void {}
};
