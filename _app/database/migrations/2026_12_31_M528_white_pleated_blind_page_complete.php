<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The white pleated blind gets every part of its page that was still empty and can be written from what is known about it (owner's
 * request 16.12.2026): its questions and answers in the SEO panel's list in five languages (ADR-0802), the colour guide as its chosen
 * guide, and the control rod and the tape remover spray as the products that go with it. A list somebody already filled is kept.
 */
return new class extends Migration
{
    private const string PRODUCT = 'beyaz-plise-perde';

    private const string GUIDE = 'plise-perde-renkleri';

    /**
     * @var list<string>
     */
    private const array COMPLEMENTARY = ['tavan-tipi-plise-perde-cubugu', 'bant-sokucu-sprey'];

    /**
     * @var array<string, list<array{question: string, answer: string}>>
     */
    private const array FAQ = [
        'tr' => [
            ['question' => 'Beyaz plise perde hangi ölçülerde üretilir?', 'answer' => 'En 5–150 cm, boy 5–300 cm aralığında, pencerenin gerçek ölçüsüne göre üretilir. 1 m² altındaki perdeler 1 m² üzerinden fiyatlanır; ölçü toleransı ±5 mm’dir.'],
            ['question' => 'Pencerede hangi montaj tipi kullanılır?', 'answer' => 'Pencerede vidalı, yapıştırma ve braketli montaj kullanılır. Vidalı tipte ray, doğramaya vidalanan aparatlara oturur; yapıştırma montajda çift taraflı bant kullanılır ve delik açılmaz.'],
            ['question' => 'Kumaşı nedir, katlar zamanla açılır mı?', 'answer' => 'Kumaş %100 polyesterdir ve kalıcı katlama işleminden geçer; ray alüminyumdur. Bu işlem sayesinde kumaş silindikten sonra da katlar biçimini korur.'],
            ['question' => 'Perdede sarkan ip var mı?', 'answer' => 'Perde kablosuzdur; sarkan ip bulunmaz. Bu yüzden çocuk ve evcil hayvan bulunan evlerde de rahat kullanılır.'],
        ],
        'en' => [
            ['question' => 'What sizes is the white pleated blind made in?', 'answer' => 'It is made to the window\'s real measurements, 5–150 cm wide and 5–300 cm high. Blinds under 1 m² are priced as 1 m²; the size tolerance is ±5 mm.'],
            ['question' => 'Which mounting is used on a window?', 'answer' => 'Windows use screw, adhesive or bracket mounting. With screw mounting the rail sits on brackets screwed to the frame; adhesive mounting uses double-sided tape and needs no drilling.'],
            ['question' => 'What is the fabric, and do the pleats loosen over time?', 'answer' => 'The fabric is 100% polyester with a permanent pleating finish, on an aluminum rail. Thanks to this finish, the pleats keep their shape even after the fabric is wiped.'],
            ['question' => 'Does the blind have hanging cords?', 'answer' => 'The blind is cordless, so there are no hanging cords. This makes it easy to use in homes with children and pets.'],
        ],
        'de' => [
            ['question' => 'In welchen Maßen wird das weiße Plissee gefertigt?', 'answer' => 'Es wird nach den tatsächlichen Fenstermaßen gefertigt, 5–150 cm breit und 5–300 cm hoch. Plissees unter 1 m² werden mit 1 m² berechnet; die Maßtoleranz beträgt ±5 mm.'],
            ['question' => 'Welche Montage wird am Fenster verwendet?', 'answer' => 'Am Fenster werden Schraub-, Klebe- und Winkelmontage verwendet. Bei der Schraubmontage sitzt die Schiene auf am Rahmen verschraubten Haltern; die Klebemontage nutzt doppelseitiges Klebeband und kommt ohne Bohren aus.'],
            ['question' => 'Aus welchem Stoff besteht es, und lösen sich die Falten mit der Zeit?', 'answer' => 'Der Stoff besteht zu 100 % aus Polyester mit dauerhafter Plissierung, die Schiene aus Aluminium. Dank dieser Behandlung behalten die Falten auch nach dem Abwischen ihre Form.'],
            ['question' => 'Hat das Plissee herabhängende Schnüre?', 'answer' => 'Das Plissee ist schnurlos, es hängen keine Schnüre herab. Deshalb eignet es sich auch für Haushalte mit Kindern und Haustieren.'],
        ],
        'fr' => [
            ['question' => 'Dans quelles dimensions le store plissé blanc est-il fabriqué ?', 'answer' => 'Il est fabriqué aux mesures réelles de la fenêtre, de 5 à 150 cm de large et de 5 à 300 cm de haut. Les stores de moins de 1 m² sont facturés 1 m² ; la tolérance de mesure est de ±5 mm.'],
            ['question' => 'Quelle pose utilise-t-on sur une fenêtre ?', 'answer' => 'Sur une fenêtre, on utilise la pose vissée, adhésive ou sur équerres. En pose vissée, le rail se fixe sur des supports vissés au cadre ; la pose adhésive utilise un ruban double face, sans perçage.'],
            ['question' => 'Quel est le tissu, et les plis se relâchent-ils avec le temps ?', 'answer' => 'Le tissu est 100 % polyester avec un plissage permanent, sur un rail en aluminium. Grâce à ce traitement, les plis gardent leur forme même après un essuyage.'],
            ['question' => 'Le store a-t-il des cordons qui pendent ?', 'answer' => 'Le store est sans cordon : aucun fil ne pend. Il convient donc aussi aux foyers avec enfants et animaux.'],
        ],
        'nl' => [
            ['question' => 'In welke maten wordt het witte plisségordijn gemaakt?', 'answer' => 'Het wordt op de echte maten van het raam gemaakt, 5–150 cm breed en 5–300 cm hoog. Gordijnen onder 1 m² worden als 1 m² berekend; de maattolerantie is ±5 mm.'],
            ['question' => 'Welke montage wordt op een raam gebruikt?', 'answer' => 'Op een raam worden schroef-, kleef- en beugelmontage gebruikt. Bij schroefmontage rust de rail op houders die in het kozijn zijn geschroefd; kleefmontage gebruikt dubbelzijdige tape en vraagt geen boorgaten.'],
            ['question' => 'Wat is de stof, en verslappen de plooien na verloop van tijd?', 'answer' => 'De stof is 100% polyester met een permanente plissering, op een aluminium rail. Dankzij deze behandeling houden de plooien hun vorm, ook na het afnemen van de stof.'],
            ['question' => 'Heeft het gordijn hangende koorden?', 'answer' => 'Het gordijn is snoerloos, er hangen geen koorden. Daardoor is het ook geschikt voor huishoudens met kinderen en huisdieren.'],
        ],
    ];

    public function up(): void
    {
        $productId = $this->productId(self::PRODUCT);

        if ($productId === null) {
            return;
        }

        foreach (self::FAQ as $locale => $items) {
            DB::table('seo_metadata')->where('product_id', $productId)->where('locale', $locale)
                ->where(static fn ($query) => $query->whereNull('faq')->orWhere('faq', '[]'))
                ->update(['faq' => json_encode($items, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
        }

        $curation = json_decode((string) DB::table('products')->where('id', $productId)->value('curation'), true) ?: [];
        $curation['complementary'] = ($curation['complementary'] ?? []) !== [] ? $curation['complementary'] : array_values(array_filter(array_map($this->productId(...), self::COMPLEMENTARY)));
        $curation['guide_page_id'] ??= DB::table('slugs')->where('locale', 'tr')->where('slug', self::GUIDE)->whereNotNull('page_id')->value('page_id');

        DB::table('products')->where('id', $productId)->update(['curation' => json_encode($curation, JSON_THROW_ON_ERROR), 'updated_at' => now()]);

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void
    {
        // What was filled stays: it is editable in the product and SEO panels.
    }

    private function productId(string $slug): ?int
    {
        $id = DB::table('slugs')->where('locale', 'tr')->where('slug', $slug)->whereNotNull('product_id')->value('product_id');

        return $id === null ? null : (int) $id;
    }
};
