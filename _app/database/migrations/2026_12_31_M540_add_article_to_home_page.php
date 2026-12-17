<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Cache\CacheVersions;
use App\Services\Content\HomeBlocks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The home page article (owner's approval 16.12.2026, spec 087 design.md "Teknik Föy"): every language of the home page that is built
 * from blocks gets the "made to measure, from tape to door" sheet right under the blog shelf (at the end when there is none). Its
 * numbers are live tokens (`App\Services\Content\LiveFacts`), so the rounding step, the flat-price area, the order cut-off and the
 * provinces with a fitting team always match the settings. The home title and description move to the same subject; each is written
 * only while the row still holds the text it had before, so an editor's own wording is never overwritten. A language that already has
 * an article is left as it is.
 */
return new class extends Migration
{
    /**
     * locale => the article block's title and content blocks.
     *
     * @var array<string, array{title: string, blocks: list<array<string, mixed>>}>
     */
    private const array ARTICLES = [
        'tr' => [
            'title' => 'Ölçüye Özel Plise Perde: Ölçüden Kapıya Üretim Föyü',
            'blocks' => [
                [
                    'type' => 'paragraph',
                    'text' => '<p>Ölçüye özel plise perde, tek bir pencerenin en ve boyuna göre atölyede kesilen katlı kumaştır. Ortaya çıkan ürünü dört seçim biçimlendirir: sistem, tutturma yolu, doku, en sonda da rakamların kendisi. <a href="/plise-perde-fiyat-hesaplama/">Tutar</a>, değerler girildiği anda ekranda belirir; ayrıca teklif beklemek gerekmez. Hesapta her kenar <strong>{size_step} adımla yukarı yuvarlanır</strong>. Saat {order_cutoff} öncesinde onaylanan iş, atölyede yer varsa o günün planına alınır. Kargo <a href="/hizmet-bolgeleri/">seksen bir ilin tamamına</a> ulaşır. {service_provinces} adreslerinde ise yerinde ölçüm ile montaj için ekip çalışır. Aşağıdaki föy bu yolculuğu durak durak açar; her başlık, ayrıntısını taşıyan sayfaya bağlanır.</p>',
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Ölçüden Kapıya: Altı Durak',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Altı adım, boş bir çerçeveyi takılı perdeye taşır. Sıra keyfî değildir. <u>Tutturma yolu ölçümden önce seçilir</u>; zira cam içi ile cam dışı uygulamada rakamlar farklı okunur. Cam içinde genişlik üç noktadan alınır, en küçüğü yazılır. Yükseklikte ise en büyüğü aranır: soldan, ortadan, sağdan bakılır, sonuç not edilir. Doku seçimi bir süre bekleyebilir, çünkü numune zarfı rengi gün ışığında gösterir. Ödeme tamamlanınca iş atölye planına düşer. Kargoya verilen paketin takip numarası alıcıya iletilir. Son aşamada paket kapıya ulaşır ya da kurulum randevusu gerçekleşir.</p>',
                ],
                [
                    'type' => 'list',
                    'ordered' => true,
                    'items' => [
                        'Cam biçimine uygun sistemi seçmek: düz kanat, sürme kapı, çatı camı, kemer.',
                        'Tutturma yolunu belirlemek: delik izni ile tutunulacak yüzey bu kararı verir.',
                        'Metal şerit metreyle en ve boyu birkaç noktadan almak, her değeri iki kez yazmak.',
                        'Kumaşı ve rengi seçmek; kararsız kalınırsa numune istemek.',
                        'Ödemeyi tamamlamak; yerinde ölçüm seçildiyse kesim, ziyaretten sonra başlar.',
                        'Kargoyu teslim almak ya da montaj ekibini randevu gününde karşılamak.',
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Fiyatın Arkasındaki İki Kural',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Girilen 87 santimetre neden hesapta 90 olarak görünür? Üretim sabit adımlarla yürür; her kenar bir sonraki {size_step} çizgisine yuvarlanır. Fark küçük durur, yine de alana yansır. İkinci kural bir eşikle ilgilidir. Yuvarlanmış alan {flat_area} sınırını aşmıyorsa <strong>ürünün sabit fiyatı uygulanır</strong>. Eşiğin üstünde tutar, alanın <a href="/plise-perde-fiyatlari/">metrekare fiyatıyla</a> çarpımından çıkar. Bu düzen küçük bir mutfak camında sürprizi ortadan kaldırır. Geniş bir salon camında ise bedel, kaplanan yüzeyle orantılı büyür. Tablo aynı kuralı dört farklı ölçüyle gösterir. Seçilen modelin kesin tutarı için <a href="/plise-perde-fiyat-hesaplama/">hesaplayıcı</a> tek kaynak olarak kalır.</p>',
                ],
                [
                    'type' => 'table',
                    'caption' => 'Örnek ölçülerle fiyat kuralı',
                    'columns' => [
                        'Girilen ölçü',
                        'Hesaba giren ölçü',
                        'Alan',
                        'Uygulanan kural',
                    ],
                    'rows' => [
                        [
                            '60 × 80 cm',
                            '{rounded:60x80}',
                            '{area:60x80}',
                            '{rule:60x80}',
                        ],
                        [
                            '87 × 143 cm',
                            '{rounded:87x143}',
                            '{area:87x143}',
                            '{rule:87x143}',
                        ],
                        [
                            '95 × 105 cm',
                            '{rounded:95x105}',
                            '{area:95x105}',
                            '{rule:95x105}',
                        ],
                        [
                            '120 × 160 cm',
                            '{rounded:120x160}',
                            '{area:120x160}',
                            '{rule:120x160}',
                        ],
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Kısıta Göre Sistem ve Montaj',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Pencere tek başına seçim yapmaz; yönü kısıt belirler. Kiracı bir hane duvara dokunamaz. Isıcamlı cam balkon profilinde bazı üreticiler vidayı önermez. Mutfakta toz tutmayan bir yüzey aranır. <a href="/plise-perde-sistemleri/">Dokuz sistem</a> ile <a href="/plise-perde-montaji/">yedi tutturma yolu</a> bu sorulara farklı yanıtlar sunar. Aşağıdaki çizelge sık karşılaşılan durumları birer satırda toplar. Satırlar bir sıralama taşımaz; her biri yalnız başlangıç noktasıdır. Sistem rehberi camın biçimine, montaj rehberi tutunma yüzeyine odaklanır. Kancalı yol <em>yalnız cam balkon kanadında</em> kullanılır. Pencerede vidalı, yapışkanlı, braketli ya da portraylı çözüm düşünülür.</p>',
                ],
                [
                    'type' => 'table',
                    'caption' => 'Kısıta göre başlangıç noktası',
                    'columns' => [
                        'Durum',
                        'Öne çıkan çözüm',
                        'Dikkat edilecek nokta',
                    ],
                    'rows' => [
                        [
                            'Kiralık ev, delik izni yok',
                            'Yapışkanlı montaj',
                            'Yüzey tozlu, nemli ya da çok sıcaksa bant tutmaz',
                        ],
                        [
                            'Cam balkon kanadı',
                            'Kancalı ya da yapışkanlı montaj',
                            'Isıcamlı profilde bazı üreticiler vidayı önermez',
                        ],
                        [
                            'Sık açılan vasistas kanat',
                            'Kasalı sistem',
                            'Perde kanatla birlikte hareket eder',
                        ],
                        [
                            'Balkon çıkışı, sürme kapı',
                            'Dikey sistem',
                            'Perde yana yığılır, geçiş açık kalır',
                        ],
                        [
                            'Çatı penceresi',
                            'Eğimli sistem',
                            'Yan teller kumaşı eğime paralel tutar',
                        ],
                        [
                            'Cam tavan, kış bahçesi',
                            'Tavan sistemi',
                            'Yan teller kumaşı cama yakın tutar',
                        ],
                        [
                            'Kemer, daire, elips',
                            'Yuvarlak ya da oval sistem',
                            'Sabit pano; ovalde şablonla kesim',
                        ],
                        [
                            'Toz tutmaması istenen cam',
                            'Çift cam arası sistem',
                            'Mekanizma ısıcamın içinde çalışır',
                        ],
                        [
                            'Uzaktan kumanda isteği',
                            'Motorlu montaj',
                            'Sabit 230 V bağlantıyı yetkili elektrikçi yapar',
                        ],
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Kumaş Işığı Nasıl Yönetir?',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Işık geçirgenliği üç sınıfta toplanır: tül, yarı karartma, tam karartma. Sınıf, gündüz odanın ne kadar aydınlık kalacağını belirler. Akşam saatlerinde denge değişir. İçeride lamba yanınca <a href="/tul-plise-perde/">tül dokunun</a> ardından oda dışarıdan fark edilir. Gece mahremiyeti arayan bir hane bu yüzden iki kumaşı tek sistemde birleştiren <a href="/gece-gunduz-plise-perde/">gece gündüz modeline</a> yönelir. En koyu dokuda bile <em>ince bir aydınlık</em> kenarlardan sızabilir; neden, perdenin cama oturma biçimidir. Isı tarafında başka bir yapı devreye girer. <a href="/honeycomb-plise-perde/">Petekli kumaşın</a> odacıkları cam önünde ek bir hava katmanı kurar. Rengi ekran yerine elde görmek için numune zarfı istenir.</p>',
                ],
                [
                    'type' => 'table',
                    'caption' => 'Kumaş aileleri bir bakışta',
                    'columns' => [
                        'Kumaş',
                        'Işıkla ilişkisi',
                        'Öne çıktığı yer',
                    ],
                    'rows' => [
                        [
                            'Tül',
                            'Işığı süzer, dışarısı belli belirsiz görünür',
                            'Manzaralı salon, mutfak, çalışma köşesi',
                        ],
                        [
                            'Düz',
                            'Tek renk yüzey; geçirgenlik kumaşa göre değişir',
                            'Doğramayla ton uyumu aranan oda',
                        ],
                        [
                            'Blackout',
                            'Işık geçirmez kaplama ya da çok katman',
                            'Yatak odası, bebek odası, ev sineması',
                        ],
                        [
                            'Gece gündüz',
                            'İki kumaş birbirinden bağımsız hareket eder',
                            'Gündüz ışık, akşam mahremiyet istenen oda',
                        ],
                        [
                            'Honeycomb',
                            'Hava odacıkları cam önünde katman kurar',
                            'Isı yalıtımı aranan cam',
                        ],
                        [
                            'Düet',
                            'Petek yapı ile tül bir arada çalışır',
                            'Aydınlık kalması istenen yalıtımlı oda',
                        ],
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Ölçüde En Sık Kaçan Ayrıntılar',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Kusursuz kesilmiş bir perde, yanlış yazılmış tek bir rakam yüzünden çerçeveye oturmayabilir. Sonuç ağırdır. Kişisel ihtiyaca göre hazırlanan mallar, Mesafeli Sözleşmeler Yönetmeliği\'nin 15. maddesine göre <strong>cayma hakkı dışında kalır</strong>. Ürün kusursuz olsa bile fikir değişikliği iade gerekçesi sayılmaz. Denetim bu nedenle kesimden önce yapılır. Aşağıdaki liste, <a href="/olcu-rehberi/">ölçü rehberinin</a> uyardığı noktaları bir arada toplar. Tereddüt hâlinde <a href="/olcu-alma-destegi/">ölçü alma desteği</a> sipariş öncesinde devreye girer. Hizmet illerinde ise değerleri ekip yazar. Ölçüde metal şerit metre kullanılır; esneyen kumaş metre yanıltır.</p>',
                ],
                [
                    'type' => 'list',
                    'ordered' => false,
                    'items' => [
                        'Genişliği tek noktadan almak; cam içinde üst, orta, alt okunur, en küçüğü yazılır.',
                        'Cam içi uygulamada ölçüye pay eklemek; perde boşluğa sığmayabilir.',
                        'Kasa derinliğini ürün sayfasındaki en az montaj derinliğiyle karşılaştırmamak.',
                        'Santimetre istenen alana milimetre yazmak ya da en ile boyu yer değiştirmek.',
                        'Kol, kilit, radyatör gibi engelleri not etmemek.',
                        'Yan yana duran iki pencereyi tek ölçüyle geçmek; aralarında birkaç milimetre fark çıkabilir.',
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Teslimat ve Kurulum: İki Yol',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Gönderim seksen bir ilin tamamına ulaşır. Bu yolda ölçüyü de kurulumu da kılavuz eşliğinde alıcı kendisi üstlenir. {service_province_count} ilde tablo değişir. {service_provinces} adreslerinde ekip keşif, yerinde ölçüm, <a href="/montaj/">kurulum</a> için eve gelebilir. Tahmini teslim tarihi ürün sayfasında, sepette, ödeme adımında, sipariş onayında görünür. Üretim ödemenin ardından başlar; ölçü ziyareti seçildiyse kesim ziyaretten sonra yapılır. Paket, teslim sırasında kuryenin önünde kontrol edilir. Yasal üst sınır da bellidir: mal satışında azami süre, siparişin satıcıya ulaşmasından itibaren otuz gündür.</p>',
                ],
            ],
        ],
        'en' => [
            'title' => 'Made-to-Measure Pleated Blinds: From Tape Measure to Doorstep',
            'blocks' => [
                [
                    'type' => 'paragraph',
                    'text' => '<p>A made-to-measure pleated blind is folded fabric cut to fit one window. Four choices shape it: the system, the fixing method, the material and, last, the figures. The <a href="/en/pleated-blind-price-calculator/">price</a> appears on screen as soon as the sizes go in. Nobody waits for a quote. In the calculation, every side is <strong>rounded up in {size_step} steps</strong>. A job confirmed before {order_cutoff} joins that day\'s plan if the workshop has capacity. <a href="/en/delivery-and-shipping/">Shipping</a> reaches all 81 provinces of Türkiye. In {service_provinces}, a team also measures and fits on site. This sheet follows the route stop by stop. Each heading links to the page holding the detail.</p>',
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'From Tape Measure to Doorstep: Six Stops',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Six stages turn a bare frame into a fitted blind. The sequence matters. <u>Pick the mounting before measuring</u>, as inside and outside mounts read the figures in opposite ways. Within the recess, width is taken at three points and the smallest is written down. Height works the other way round. Look left, centre and right, then note the largest. Colour can wait a little; a sample envelope shows it in daylight. Once payment is complete, the job enters the workshop plan. The buyer receives a tracking number when the parcel ships. At the final stop, the box arrives or the fitting appointment takes place.</p>',
                ],
                [
                    'type' => 'list',
                    'ordered' => true,
                    'items' => [
                        'Pick the system that suits the glass: flat sash, sliding door, roof window, arch.',
                        'Decide the fixing method: permission to drill and the surface to hold on to settle this.',
                        'Measure width and height at several points with a metal tape and write each value twice.',
                        'Choose the fabric and colour; order a sample when in doubt.',
                        'Complete payment; if an on-site measurement was booked, cutting starts after the visit.',
                        'Receive the parcel, or meet the installation team on the appointment day.',
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Two Rules Behind the Price',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Why does an entered 87 centimetres become 90 in the calculation? Cutting runs in fixed increments. Every side rounds up to the next {size_step} line. The gap looks small, yet it changes the area. The second rule concerns a threshold. If the rounded area stays within {flat_area}, <strong>the flat price applies</strong>. Above it, the amount equals the area multiplied by the <a href="/en/pleated-blind-prices/">price per square metre</a>. A small kitchen pane therefore holds no surprises. On a wide living-room window, cost grows in line with the surface covered. The table runs the same rule on four sample sizes. For the exact amount of a chosen model, the <a href="/en/pleated-blind-price-calculator/">calculator</a> stays the single reference.</p>',
                ],
                [
                    'type' => 'table',
                    'caption' => 'The price rule with sample sizes',
                    'columns' => [
                        'Entered size',
                        'Size used for pricing',
                        'Area',
                        'Rule applied',
                    ],
                    'rows' => [
                        [
                            '60 × 80 cm',
                            '{rounded:60x80}',
                            '{area:60x80}',
                            '{rule:60x80}',
                        ],
                        [
                            '87 × 143 cm',
                            '{rounded:87x143}',
                            '{area:87x143}',
                            '{rule:87x143}',
                        ],
                        [
                            '95 × 105 cm',
                            '{rounded:95x105}',
                            '{area:95x105}',
                            '{rule:95x105}',
                        ],
                        [
                            '120 × 160 cm',
                            '{rounded:120x160}',
                            '{area:120x160}',
                            '{rule:120x160}',
                        ],
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'System and Mounting by Constraint',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>The opening alone does not decide; the constraint does. A tenant may not touch the wall. On insulated glass balcony profiles, some manufacturers advise against screws. A kitchen calls for a surface free of dust. <a href="/en/systems/">Nine systems</a> and <a href="/en/installation/">seven fixing methods</a> answer these needs in their own way. The chart below puts common situations in one row each. Rows carry no ranking; each one is simply a starting point. The systems guide looks at the shape of the pane. The mounting guide looks at the surface that bears the weight. Hooks are used only on <em>glass balcony sashes</em>. Windows take screwed, adhesive, bracket or portray fixing.</p>',
                ],
                [
                    'type' => 'table',
                    'caption' => 'Where to start, by constraint',
                    'columns' => [
                        'Situation',
                        'Leading solution',
                        'Point to watch',
                    ],
                    'rows' => [
                        [
                            'Rented home, no drilling allowed',
                            'Adhesive mounting',
                            'Tape will not hold on a dusty, damp or very hot surface',
                        ],
                        [
                            'Glass balcony sash',
                            'Hook or adhesive mounting',
                            'Some manufacturers advise against screws on insulated profiles',
                        ],
                        [
                            'Tilt-and-turn sash opened often',
                            'Cased system',
                            'The blind moves together with the sash',
                        ],
                        [
                            'Balcony exit, sliding door',
                            'Vertical system',
                            'The blind stacks to the side and the passage stays clear',
                        ],
                        [
                            'Roof window',
                            'Sloped system',
                            'Side wires keep the fabric parallel to the slope',
                        ],
                        [
                            'Glass ceiling, conservatory',
                            'Ceiling system',
                            'Side wires keep the fabric close to the glass',
                        ],
                        [
                            'Arch, circle, ellipse',
                            'Round or oval system',
                            'Fixed panel; oval cut from a template',
                        ],
                        [
                            'Glass that should not collect dust',
                            'Between-glass system',
                            'The mechanism works inside the insulated glass unit',
                        ],
                        [
                            'Remote control wanted',
                            'Motorised mounting',
                            'A fixed 230 V connection is made by a licensed electrician',
                        ],
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'How Fabric Manages Light',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Light transmission falls into three classes: sheer, semi-blackout and full blackout. The class sets how bright a space stays by day. Evening shifts the balance. Once a lamp is on inside, people outside can see in through a <a href="/en/sheer-pleated-blinds/">sheer weave</a>. Households wanting privacy at night therefore turn to the <a href="/en/day-and-night-pleated-blinds/">day and night model</a>. It combines two fabrics in one frame. Even the darkest cloth may let a <em>thin line of light</em> slip past the edges. The cause is how the pleats sit against the pane. Heat calls for another structure. <a href="/en/honeycomb-pleated-blinds/">Honeycomb cells</a> trap an extra layer of air behind the glazing. A sample envelope shows the real colour in hand, not on screen.</p>',
                ],
                [
                    'type' => 'table',
                    'caption' => 'Fabric families at a glance',
                    'columns' => [
                        'Fabric',
                        'Relation to light',
                        'Where it stands out',
                    ],
                    'rows' => [
                        [
                            'Sheer',
                            'Filters light; the outside stays faintly visible',
                            'Living room with a view, kitchen, study corner',
                        ],
                        [
                            'Plain',
                            'Single-colour surface; transmission depends on the fabric',
                            'Room where the tone should match the frame',
                        ],
                        [
                            'Blackout',
                            'Light-blocking coating or several layers',
                            'Bedroom, nursery, home cinema',
                        ],
                        [
                            'Day and night',
                            'Two fabrics move independently of each other',
                            'Room that wants light by day, privacy at night',
                        ],
                        [
                            'Honeycomb',
                            'Air cells form a layer in front of the glass',
                            'Glass that needs thermal insulation',
                        ],
                        [
                            'Duette',
                            'Honeycomb structure works together with sheer',
                            'Insulated room that should stay bright',
                        ],
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'The Measuring Details Most Often Missed',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>A perfectly cut blind may still miss its frame because of one wrong figure. The consequence is serious. Under Article 15 of the Turkish Distance Contracts Regulation, made-to-order goods carry <strong>no right of withdrawal</strong>. A change of mind is no ground for a return, even with a flawless product. So the check comes before cutting. The list below collects the points the <a href="/en/measuring-guide/">measuring guide</a> warns about. When in doubt, <a href="/en/free-measurement-support/">measurement support</a> helps ahead of the purchase. In the service provinces, a technician records the values instead. Use a metal tape measure; a cloth tape stretches and misleads.</p>',
                ],
                [
                    'type' => 'list',
                    'ordered' => false,
                    'items' => [
                        'Reading the width at one point; in the recess, check top, middle, bottom, keep the smallest.',
                        'Adding an allowance for an inside mount; the blind may not fit the recess.',
                        'Not comparing the recess depth with the minimum mounting depth on the product page.',
                        'Writing millimetres where centimetres are asked, or swapping width and height.',
                        'Not noting obstacles such as handles, locks or radiators.',
                        'Measuring two neighbouring windows once; they can differ by a few millimetres.',
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Delivery and Installation: Two Routes',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Delivery covers the whole country. On this route the buyer measures and installs, following the enclosed instructions. In {service_province_count} provinces the picture changes. In {service_provinces}, a team can visit to survey, measure and <a href="/en/free-installation/">fit</a>. The estimated delivery date shows on the product page, in the cart and at checkout. It also appears in the confirmation email. Manufacturing starts after payment; with a measuring visit booked, cutting follows the visit. Check the parcel in front of the courier at handover. The legal ceiling is clear as well. For goods, the maximum is thirty days from when the seller receives the purchase.</p>',
                ],
            ],
        ],
        'de' => [
            'title' => 'Plissees nach Maß: vom Maßband bis zur Haustür',
            'blocks' => [
                [
                    'type' => 'paragraph',
                    'text' => '<p>Ein Plissee nach Maß ist gefalteter Stoff, zugeschnitten auf ein einzelnes Fenster. Vier Entscheidungen prägen es: System, Befestigung, Gewebe und zuletzt die Zahlen. Der <a href="/de/plissee-preisrechner/">Preis</a> erscheint auf dem Bildschirm, sobald die Maße eingetragen sind. Niemand wartet auf ein Angebot. Bei der Berechnung wird jede Seite <strong>in {size_step}-Schritten aufgerundet</strong>. Ein vor {order_cutoff} Uhr bestätigter Auftrag kommt in den Tagesplan, wenn die Werkstatt Kapazität hat. Der <a href="/de/lieferung-und-versand/">Versand</a> erreicht alle 81 Provinzen der Türkei. In {service_provinces} misst und montiert zusätzlich ein Team vor Ort. Dieses Blatt geht den Weg Station für Station durch. Alle Überschriften führen zur Seite mit den Einzelheiten.</p>',
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Vom Maßband bis zur Haustür: sechs Stationen',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Sechs Etappen machen aus einem leeren Rahmen ein montiertes Plissee. Die Reihenfolge hat einen Grund. <u>Zuerst die Montageart wählen</u>, denn innen und außen werden die Werte unterschiedlich gelesen. In der Öffnung misst man die Breite an drei Punkten; der kleinste Wert zählt. Bei der Höhe gilt das Gegenteil. Links, mittig und rechts messen, dann den größten Wert notieren. Die Farbe darf etwas warten, denn ein Musterumschlag zeigt sie im Tageslicht. Nach der Zahlung rückt der Auftrag in den Fertigungsplan. Die Sendungsnummer des Pakets erhält der Käufer. An der letzten Station kommt der Karton an, oder der Termin für den Einbau findet statt.</p>',
                ],
                [
                    'type' => 'list',
                    'ordered' => true,
                    'items' => [
                        'Das passende System zur Verglasung wählen: Flügel, Schiebetür, Dachfenster, Bogen.',
                        'Die Befestigung festlegen: Bohrerlaubnis und tragender Untergrund entscheiden.',
                        'Breite und Höhe mit einem Metallmaßband an mehreren Punkten messen und doppelt notieren.',
                        'Stoff und Farbe wählen; bei Unsicherheit ein Muster bestellen.',
                        'Bezahlen; mit gebuchtem Aufmaß vor Ort beginnt der Zuschnitt nach dem Besuch.',
                        'Das Paket annehmen oder das Montageteam am Termin empfangen.',
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Zwei Regeln hinter dem Preis',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Warum werden eingegebene 87 Zentimeter in der Rechnung zu 90? Gefertigt wird in festen Stufen. Jede Seite rundet auf die nächste {size_step}-Marke auf. Der Unterschied wirkt klein, verändert aber die Fläche. Die zweite Regel betrifft einen Schwellenwert. Bleibt die gerundete Fläche bis {flat_area}, <strong>gilt der Festpreis des Produkts</strong>. Darüber ergibt sich der Betrag aus der Fläche mal dem <a href="/de/plissee-preise/">Quadratmeterpreis</a>. So bringt ein kleines Küchenfenster keine Überraschung. Bei einer breiten Wohnzimmerscheibe wächst der Betrag mit der bedeckten Oberfläche. Die Tabelle wendet die Regel auf vier Beispielmaße an. Für den genauen Betrag eines gewählten Modells bleibt der <a href="/de/plissee-preisrechner/">Preisrechner</a> die einzige Quelle.</p>',
                ],
                [
                    'type' => 'table',
                    'caption' => 'Die Preisregel an Beispielmaßen',
                    'columns' => [
                        'Eingegebenes Maß',
                        'Berechnetes Maß',
                        'Fläche',
                        'Angewandte Regel',
                    ],
                    'rows' => [
                        [
                            '60 × 80 cm',
                            '{rounded:60x80}',
                            '{area:60x80}',
                            '{rule:60x80}',
                        ],
                        [
                            '87 × 143 cm',
                            '{rounded:87x143}',
                            '{area:87x143}',
                            '{rule:87x143}',
                        ],
                        [
                            '95 × 105 cm',
                            '{rounded:95x105}',
                            '{area:95x105}',
                            '{rule:95x105}',
                        ],
                        [
                            '120 × 160 cm',
                            '{rounded:120x160}',
                            '{area:120x160}',
                            '{rule:120x160}',
                        ],
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'System und Montage nach Einschränkung',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Nicht das Fenster entscheidet, sondern die Einschränkung. Wer zur Miete wohnt, darf die Wand nicht anbohren. Bei isolierverglasten Glasbalkonprofilen raten manche Hersteller von Schrauben ab. In der Küche zählt eine Oberfläche, die keinen Staub sammelt. <a href="/de/plissees-systeme/">Neun Systeme</a> und <a href="/de/plissees-montage/">sieben Befestigungswege</a> antworten darauf jeweils anders. Die folgende Übersicht fasst häufige Situationen in je einer Zeile zusammen. Die Zeilen bilden keine Rangfolge; jede ist nur ein Ausgangspunkt. Die Systemseite folgt der Form der Scheibe. Die Befestigungsseite folgt dem tragenden Untergrund. Haken kommen <em>nur an Glasbalkonflügeln</em> zum Einsatz. Am Fenster sind Schrauben, Klebeband, Winkel oder Portray gefragt.</p>',
                ],
                [
                    'type' => 'table',
                    'caption' => 'Ausgangspunkt nach Einschränkung',
                    'columns' => [
                        'Situation',
                        'Naheliegende Lösung',
                        'Worauf achten',
                    ],
                    'rows' => [
                        [
                            'Mietwohnung, Bohren nicht erlaubt',
                            'Montage mit Klebeband',
                            'Auf staubigen, feuchten oder sehr heißen Flächen hält das Band nicht',
                        ],
                        [
                            'Glasbalkonflügel',
                            'Montage mit Haken oder Klebeband',
                            'Manche Hersteller raten bei Isolierprofilen von Schrauben ab',
                        ],
                        [
                            'Oft geöffneter Drehkippflügel',
                            'Kassettenplissee-System',
                            'Das Plissee bewegt sich mit dem Flügel',
                        ],
                        [
                            'Balkonausgang, Schiebetür',
                            'Vertikales System',
                            'Das Plissee schiebt sich zur Seite, der Durchgang bleibt frei',
                        ],
                        [
                            'Dachfenster',
                            'Schrägplissee-System',
                            'Seitliche Spannseile halten den Stoff parallel zur Neigung',
                        ],
                        [
                            'Glasdach, Wintergarten',
                            'Deckenplissee-System',
                            'Seitliche Spannseile halten den Stoff nah am Glas',
                        ],
                        [
                            'Bogen, Kreis, Ellipse',
                            'Rund- oder Ovalplissee-System',
                            'Feste Fläche; Oval nach Schablone zugeschnitten',
                        ],
                        [
                            'Scheibe ohne Staubfang',
                            'Zwischenverglasungsplissee-System',
                            'Die Mechanik arbeitet im Isolierglas',
                        ],
                        [
                            'Bedienung per Fernbedienung',
                            'Motorisierte Montage',
                            'Den festen 230-V-Anschluss legt eine Elektrofachkraft',
                        ],
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Wie der Stoff das Licht lenkt',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Die Lichtdurchlässigkeit kennt drei Klassen: Voile, Halbverdunkelung und Vollverdunkelung. Die Klasse bestimmt, wie hell ein Zimmer tagsüber bleibt. Am Abend verschiebt sich das Gleichgewicht. Brennt drinnen eine Lampe, ist der Raum hinter einem <a href="/de/voile-plissees/">Voile-Gewebe</a> von außen erkennbar. Wer nachts Privatsphäre sucht, wählt deshalb das <a href="/de/tag-und-nacht-plissees/">Tag-und-Nacht-Modell</a>. Es vereint zwei Stoffe in einer Anlage. Selbst das dunkelste Gewebe kann <em>einen feinen Lichtstreifen</em> an den Rändern durchlassen. Der Grund liegt im Sitz der Falten an der Scheibe. Für Wärme braucht es andere Strukturen. <a href="/de/wabenplissees/">Wabenzellen</a> bilden ein zusätzliches Luftpolster vor dem Glas. Ein Musterumschlag zeigt die echte Farbe in der Hand statt am Bildschirm.</p>',
                ],
                [
                    'type' => 'table',
                    'caption' => 'Stofffamilien auf einen Blick',
                    'columns' => [
                        'Stoff',
                        'Verhältnis zum Licht',
                        'Wo er überzeugt',
                    ],
                    'rows' => [
                        [
                            'Voile',
                            'Filtert Licht; draußen bleibt schemenhaft sichtbar',
                            'Wohnzimmer mit Aussicht, Küche, Arbeitsecke',
                        ],
                        [
                            'Uni',
                            'Einfarbige Fläche; Durchlässigkeit je nach Stoff',
                            'Raum, dessen Ton zum Rahmen passen soll',
                        ],
                        [
                            'Verdunkelung',
                            'Lichtundurchlässige Beschichtung oder mehrere Lagen',
                            'Schlafzimmer, Kinderzimmer, Heimkino',
                        ],
                        [
                            'Tag und Nacht',
                            'Zwei Stoffe bewegen sich unabhängig voneinander',
                            'Raum mit Licht am Tag und Sichtschutz am Abend',
                        ],
                        [
                            'Waben',
                            'Luftkammern bilden eine Schicht vor dem Glas',
                            'Scheibe, die Wärmedämmung braucht',
                        ],
                        [
                            'Duette',
                            'Wabenstruktur und Voile arbeiten zusammen',
                            'Gedämmter Raum, der hell bleiben soll',
                        ],
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Die häufigsten Messfehler',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Ein perfekt zugeschnittenes Plissee passt womöglich nicht, weil eine einzige Zahl falsch notiert wurde. Die Folge wiegt schwer. Nach Art. 15 der türkischen Verordnung über Fernabsatzverträge haben Maßanfertigungen <strong>kein Widerrufsrecht</strong>. Auch bei einwandfreier Ware ist ein Sinneswandel kein Rückgabegrund. Geprüft wird darum vor dem Zuschnitt. Die Liste unten sammelt die Punkte, vor denen die <a href="/de/messanleitung/">Messanleitung</a> warnt. Bei Zweifeln hilft die <a href="/de/kostenlose-messhilfe/">Messhilfe</a> schon vor dem Kauf. In den Serviceprovinzen notiert ein Techniker die Werte. Ein Metallmaßband ist Pflicht; ein Schneidermaßband dehnt sich und führt in die Irre.</p>',
                ],
                [
                    'type' => 'list',
                    'ordered' => false,
                    'items' => [
                        'Breite nur an einer Stelle messen; oben, mittig, unten prüfen und den kleinsten Wert nehmen.',
                        'Bei Montage in der Öffnung Zugabe addieren; das Plissee passt dann womöglich nicht hinein.',
                        'Die Tiefe der Öffnung nicht mit der Mindesteinbautiefe auf der Produktseite vergleichen.',
                        'Millimeter eintragen, wo Zentimeter verlangt sind, oder Breite und Höhe vertauschen.',
                        'Hindernisse wie Griffe, Schlösser oder Heizkörper nicht notieren.',
                        'Zwei benachbarte Fenster nur einmal messen; sie können um einige Millimeter abweichen.',
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Lieferung und Montage: zwei Wege',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Die Lieferung deckt das ganze Land ab. Auf diesem Weg misst und montiert der Käufer selbst, nach der beiliegenden Anleitung. In {service_province_count} Provinzen sieht es anders aus. In {service_provinces} kann ein Team für Besichtigung, Aufmaß und <a href="/de/kostenlose-montage/">Montage</a> kommen. Das voraussichtliche Lieferdatum steht auf der Produktseite, im Warenkorb und an der Kasse. Auch die Bestellbestätigung nennt es. Die Fertigung beginnt nach der Zahlung; bei gebuchtem Aufmaß folgt der Zuschnitt dem Besuch. Das Paket prüft man bei der Übergabe vor dem Kurier. Auch die gesetzliche Obergrenze ist klar. Bei Warenkäufen sind es höchstens dreißig Tage ab Eingang der Bestellung beim Verkäufer.</p>',
                ],
            ],
        ],
        'fr' => [
            'title' => "Stores plissés sur mesure\u{202F}: du mètre ruban à votre porte",
            'blocks' => [
                [
                    'type' => 'paragraph',
                    'text' => "<p>Un store plissé sur mesure est un tissu plié, taillé à la mesure d’une seule fenêtre. Quatre choix le façonnent\u{202F}: système, fixation, matière et, pour finir, les chiffres. Le <a href=\"/fr/calculateur-prix-store-plisse/\">prix</a> s’affiche à l’écran dès la saisie des dimensions. Aucun devis à attendre. Au calcul, chaque côté est <strong>arrondi au palier supérieur</strong> de {size_step}. Validée avant {order_cutoff}, une commande entre au planning du jour, selon la place à l’atelier. La <a href=\"/fr/livraison-et-expedition/\">livraison</a> couvre les 81 provinces de Turquie. À {service_provinces}, une équipe mesure et installe aussi sur place. Cette fiche suit le parcours étape par étape. Chaque intertitre renvoie à la page qui détaille le sujet.</p>",
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => "Du mètre ruban à votre porte\u{202F}: six étapes",
                ],
                [
                    'type' => 'paragraph',
                    'text' => "<p>Six étapes mènent d’un cadre nu à un store posé. L’ordre a sa raison. <u>La pose se choisit d’abord</u>\u{202F}: en tableau ou en applique, les chiffres diffèrent. En embrasure, la largeur se relève en trois points\u{202F}; on retient la plus petite. Pour la hauteur, c’est l’inverse. On regarde à gauche, au centre, à droite, puis on note la plus grande. La couleur attendra un peu\u{202F}; une pochette d’échantillons la montre à la lumière du jour. Après le paiement, le travail rejoint le planning de l’atelier. L’acheteur reçoit le numéro de suivi du colis. À la dernière étape, le carton arrive ou le rendez-vous d’installation a lieu.</p>",
                ],
                [
                    'type' => 'list',
                    'ordered' => true,
                    'items' => [
                        "Choisir le système adapté au vitrage\u{202F}: battant, porte coulissante, fenêtre de toit, arche.",
                        "Arrêter la fixation\u{202F}: l’autorisation de percer et la surface porteuse en décident.",
                        'Mesurer largeur et hauteur en plusieurs points au mètre ruban métallique, noter chaque valeur deux fois.',
                        "Choisir le tissu et la couleur\u{202F}; en cas de doute, demander un échantillon.",
                        "Régler la commande\u{202F}; avec une prise de mesures sur place, la coupe suit la visite.",
                        'Réceptionner le colis ou accueillir l’équipe de pose le jour du rendez-vous.',
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Deux règles derrière le prix',
                ],
                [
                    'type' => 'paragraph',
                    'text' => "<p>Pourquoi 87 centimètres saisis deviennent-ils 90 au calcul\u{202F}? La coupe avance par paliers fixes. Chaque côté monte jusqu’au repère de {size_step} suivant. L’écart paraît mince, pourtant il modifie la superficie. La seconde règle tient à un seuil. Si le résultat arrondi ne dépasse pas {flat_area}, <strong>le prix forfaitaire s’applique</strong>. Au-delà, le montant égale la superficie multipliée par le <a href=\"/fr/prix-stores-plisses/\">prix au mètre carré</a>. Une petite vitre de cuisine ne réserve ainsi aucune surprise. Sur une large baie de séjour, le coût grandit avec la zone couverte. Les exemples ci-dessous appliquent la règle à quatre formats. Pour le montant exact d’un modèle, le <a href=\"/fr/calculateur-prix-store-plisse/\">calculateur</a> reste la seule référence.</p>",
                ],
                [
                    'type' => 'table',
                    'caption' => 'La règle de prix sur des exemples',
                    'columns' => [
                        'Dimensions saisies',
                        'Dimensions facturées',
                        'Surface',
                        'Règle appliquée',
                    ],
                    'rows' => [
                        [
                            '60 × 80 cm',
                            '{rounded:60x80}',
                            '{area:60x80}',
                            '{rule:60x80}',
                        ],
                        [
                            '87 × 143 cm',
                            '{rounded:87x143}',
                            '{area:87x143}',
                            '{rule:87x143}',
                        ],
                        [
                            '95 × 105 cm',
                            '{rounded:95x105}',
                            '{area:95x105}',
                            '{rule:95x105}',
                        ],
                        [
                            '120 × 160 cm',
                            '{rounded:120x160}',
                            '{area:120x160}',
                            '{rule:120x160}',
                        ],
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Système et pose selon la contrainte',
                ],
                [
                    'type' => 'paragraph',
                    'text' => "<p>La fenêtre seule ne tranche pas\u{202F}; la contrainte, si. Un locataire ne peut pas toucher au mur. Sur les profilés de balcon vitré à double vitrage, certains fabricants déconseillent les vis. En cuisine, on cherche une surface qui retient peu la poussière. <a href=\"/fr/plisses-systemes/\">Neuf systèmes</a> et <a href=\"/fr/plisses-montage/\">sept modes de fixation</a> répondent chacun à leur façon. La grille suivante range les situations courantes, une par ligne. Les lignes ne forment aucun classement\u{202F}; chacune n’est qu’un point de départ. La page des systèmes part de la forme du vitrage. Celle de la pose part du support porteur. Les crochets restent <em>réservés au balcon vitré</em>. Une fenêtre reçoit plutôt vis, adhésif, équerres ou portray.</p>",
                ],
                [
                    'type' => 'table',
                    'caption' => 'Point de départ selon la contrainte',
                    'columns' => [
                        'Situation',
                        'Solution en tête',
                        'Point de vigilance',
                    ],
                    'rows' => [
                        [
                            'Logement loué, perçage interdit',
                            'Pose adhésive',
                            'L’adhésif ne tient pas sur une surface poussiéreuse, humide ou très chaude',
                        ],
                        [
                            'Vantail de balcon vitré',
                            'Pose à crochets ou adhésive',
                            'Certains fabricants déconseillent les vis sur les profilés isolants',
                        ],
                        [
                            'Oscillo-battant souvent ouvert',
                            'Système en caisson',
                            'Le store bouge avec le vantail',
                        ],
                        [
                            'Sortie de balcon, porte coulissante',
                            'Système vertical',
                            'Le store se replie sur le côté, le passage reste libre',
                        ],
                        [
                            'Fenêtre de toit',
                            'Système incliné',
                            'Des câbles latéraux gardent le tissu parallèle à la pente',
                        ],
                        [
                            'Verrière, jardin d’hiver',
                            'Système de plafond',
                            'Des câbles latéraux gardent le tissu près du verre',
                        ],
                        [
                            'Arche, cercle, ellipse',
                            'Système rond ou ovale',
                            "Panneau fixe\u{202F}; l’ovale est coupé sur gabarit",
                        ],
                        [
                            'Vitrage qui ne doit pas prendre la poussière',
                            'Système entre vitrages',
                            'Le mécanisme fonctionne dans le double vitrage',
                        ],
                        [
                            'Envie d’une télécommande',
                            'Pose motorisée',
                            'Le raccordement fixe en 230 V revient à un électricien qualifié',
                        ],
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Comment le tissu gère la lumière',
                ],
                [
                    'type' => 'paragraph',
                    'text' => "<p>La transmission lumineuse se range en trois classes\u{202F}: voilage, semi-occultant et occultant. La classe fixe la clarté d’une pièce en journée. Le soir, l’équilibre change. Lampe allumée, l’intérieur devient visible du dehors derrière un <a href=\"/fr/stores-plisses-voilage/\">tissu voilage</a>. Un foyer en quête d’intimité nocturne choisit donc le <a href=\"/fr/stores-plisses-jour-et-nuit/\">modèle jour et nuit</a>. Il réunit deux tissus sur un seul mécanisme. Le tissu le plus sombre laisse parfois passer un <em>fin filet de lumière</em> sur les bords. La cause tient à l’appui des plis contre le verre. Côté chaleur, il faut une autre structure. Les alvéoles du <a href=\"/fr/stores-plisses-nid-d-abeille/\">nid d’abeille</a> créent une lame d’air devant la vitre. Une pochette d’échantillons montre la vraie teinte en main, pas sur écran.</p>",
                ],
                [
                    'type' => 'table',
                    'caption' => 'Les familles de tissus en un coup d’œil',
                    'columns' => [
                        'Tissu',
                        'Rapport à la lumière',
                        'Là où il excelle',
                    ],
                    'rows' => [
                        [
                            'Voilage',
                            "Filtre la lumière\u{202F}; l’extérieur reste vaguement visible",
                            'Séjour avec vue, cuisine, coin bureau',
                        ],
                        [
                            'Uni',
                            "Surface d’une seule couleur\u{202F}; transmission selon le tissu",
                            'Pièce où le ton doit suivre la menuiserie',
                        ],
                        [
                            'Occultant',
                            'Enduction opaque ou plusieurs couches',
                            'Chambre, chambre de bébé, home cinéma',
                        ],
                        [
                            'Jour et nuit',
                            'Deux tissus bougent indépendamment',
                            'Pièce lumineuse le jour, intime le soir',
                        ],
                        [
                            'Nid d’abeille',
                            'Des cellules d’air forment une couche devant le verre',
                            'Vitrage qui demande une isolation thermique',
                        ],
                        [
                            'Duette',
                            'Structure alvéolaire et voilage travaillent ensemble',
                            'Pièce isolée qui doit rester claire',
                        ],
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Les erreurs de mesure les plus fréquentes',
                ],
                [
                    'type' => 'paragraph',
                    'text' => "<p>Un chiffre mal noté suffit\u{202F}: la découpe, même nette, ne rentre pas dans son cadre. La conséquence est lourde. Le règlement turc sur les contrats à distance tranche, à son article 15. Un bien fait sur mesure <strong>n’ouvre aucun droit de rétractation</strong>. Un produit impeccable ne change rien\u{202F}: changer d’avis ne justifie pas un retour. La vérification précède donc la découpe. La liste ci-dessous rassemble les points signalés par le <a href=\"/fr/guide-de-mesure/\">guide de mesure</a>. En cas de doute, l’<a href=\"/fr/aide-a-la-prise-de-mesures-gratuite/\">aide à la prise de mesures</a> intervient avant l’achat. Dans les provinces desservies, un technicien relève les valeurs. On mesure au mètre ruban métallique\u{202F}; un mètre de couturière s’étire et trompe.</p>",
                ],
                [
                    'type' => 'list',
                    'ordered' => false,
                    'items' => [
                        "Relever la largeur en un seul point au lieu de trois\u{202F}: haut, milieu, bas.",
                        "Ajouter une marge pour une pose en tableau\u{202F}; le store risque de ne pas entrer.",
                        'Ne pas comparer la profondeur de l’embrasure à la profondeur minimale indiquée sur la fiche produit.',
                        'Saisir des millimètres là où l’on demande des centimètres, ou inverser largeur et hauteur.',
                        "Oublier de noter les obstacles\u{202F}: poignées, serrures, radiateurs.",
                        "Mesurer une seule fois deux fenêtres voisines\u{202F}; elles peuvent différer de quelques millimètres.",
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => "Livraison et pose\u{202F}: deux parcours",
                ],
                [
                    'type' => 'paragraph',
                    'text' => "<p>L’expédition couvre tout le pays. Sur ce parcours, l’acheteur mesure et installe lui-même, guidé par la notice jointe. Dans {service_province_count} provinces, la situation change. À {service_provinces}, une équipe peut venir relever, mesurer et <a href=\"/fr/pose-gratuite/\">poser</a>. La date de livraison estimée figure sur la fiche produit, au panier et au paiement. La confirmation de commande la reprend aussi. La fabrication suit le paiement\u{202F}; si une visite de mesure est réservée, elle attend celle-ci. Le colis se contrôle devant le livreur, à la remise. Le plafond légal est clair, lui aussi. En vente de biens, le délai maximal atteint trente jours après réception de la commande.</p>",
                ],
            ],
        ],
        'nl' => [
            'title' => 'Plisségordijnen op maat: van rolmaat tot voordeur',
            'blocks' => [
                [
                    'type' => 'paragraph',
                    'text' => '<p>Een plisségordijn op maat is gevouwen stof, op de maat van één raam gesneden. Vier keuzes bepalen het resultaat: systeem, bevestiging, materiaal en ten slotte de cijfers. De <a href="/nl/plissegordijn-prijscalculator/">prijs</a> verschijnt op het scherm zodra de maten zijn ingevuld. Een offerte afwachten is overbodig. In de berekening wordt elke zijde <strong>naar boven afgerond</strong> in stappen van {size_step}. Bevestigd vóór {order_cutoff}? Dan komt de opdracht in de dagplanning, als het atelier ruimte heeft. De <a href="/nl/levering-en-verzending/">verzending</a> bereikt alle 81 provincies van Turkije. In {service_provinces} meet en monteert bovendien een team ter plaatse. Dit overzicht loopt de route in volgorde af. Iedere kop linkt naar de pagina met de details.</p>',
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Van rolmaat tot voordeur: zes haltes',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Zes stappen maken van een leeg kozijn een hangend gordijn. De volgorde heeft een reden. <u>Kies eerst de montagewijze</u>. In de dagkant en op het kozijn lees je de cijfers anders. In de dagkant meet je de breedte op drie punten en noteer je de kleinste. Bij de hoogte geldt het omgekeerde. Kijk links, midden en rechts, en schrijf dan de grootste op. De kleur mag even wachten; een stalenenvelop toont haar bij daglicht. Na de betaling schuift het werk in de werkplanning. De koper ontvangt het trackingnummer van het pakket. Bij de laatste halte komt de doos aan of komt het team op afspraak langs.</p>',
                ],
                [
                    'type' => 'list',
                    'ordered' => true,
                    'items' => [
                        'Het systeem kiezen dat bij het glas past: draairaam, schuifpui, dakraam, boog.',
                        'De bevestiging bepalen: boortoestemming en de dragende ondergrond beslissen.',
                        'Breedte en hoogte op meerdere punten meten met een metalen rolmaat, elke waarde twee keer noteren.',
                        'Stof en kleur kiezen; bij twijfel een staal aanvragen.',
                        'Betalen; met een geboekte opmeting ter plaatse begint het snijden na het bezoek.',
                        'Het pakket aannemen of het montageteam op de afspraakdag ontvangen.',
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Twee regels achter de prijs',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Waarom wordt een ingevoerde 87 centimeter in de berekening 90? Het snijwerk loopt in vaste stappen. Elke zijde rondt af naar de volgende markering van {size_step}. Het verschil lijkt klein, toch telt het mee in het totaal. De tweede regel draait om een drempel. Blijft de afgeronde oppervlakte binnen {flat_area}, dan <strong>geldt de vaste prijs</strong>. Daarboven is het bedrag de oppervlakte maal de <a href="/nl/plissegordijn-prijzen/">prijs per vierkante meter</a>. Zo kent een klein keukenraam geen verrassingen. Bij een brede woonkamerruit groeit het bedrag mee met het bedekte vlak. De tabel past de regel toe op vier voorbeeldmaten. Voor het exacte bedrag van een gekozen model blijft de <a href="/nl/plissegordijn-prijscalculator/">calculator</a> de enige bron.</p>',
                ],
                [
                    'type' => 'table',
                    'caption' => 'De prijsregel aan de hand van voorbeelden',
                    'columns' => [
                        'Ingevoerde maat',
                        'Berekende maat',
                        'Oppervlakte',
                        'Toegepaste regel',
                    ],
                    'rows' => [
                        [
                            '60 × 80 cm',
                            '{rounded:60x80}',
                            '{area:60x80}',
                            '{rule:60x80}',
                        ],
                        [
                            '87 × 143 cm',
                            '{rounded:87x143}',
                            '{area:87x143}',
                            '{rule:87x143}',
                        ],
                        [
                            '95 × 105 cm',
                            '{rounded:95x105}',
                            '{area:95x105}',
                            '{rule:95x105}',
                        ],
                        [
                            '120 × 160 cm',
                            '{rounded:120x160}',
                            '{area:120x160}',
                            '{rule:120x160}',
                        ],
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Systeem en montage per beperking',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Niet het raam beslist, maar de beperking. Een huurder mag niet in de muur boren. Bij profielen van glazen balkons met isolatieglas raden sommige fabrikanten schroeven af. In de keuken telt een oppervlak dat stof afstoot. <a href="/nl/plisse-systemen/">Negen systemen</a> en <a href="/nl/plisse-montage/">zeven bevestigingswijzen</a> geven elk hun eigen antwoord. Het overzicht hieronder zet veelvoorkomende situaties elk op één rij. De rijen vormen geen rangorde; elke rij is alleen een vertrekpunt. De systeempagina gaat uit van de vorm van de ruit. De montagepagina gaat uit van de dragende ondergrond. Haken horen <em>alleen bij glazen balkons</em>. Bij een raam ligt schroeven, tape, beugels of portray voor de hand.</p>',
                ],
                [
                    'type' => 'table',
                    'caption' => 'Vertrekpunt per beperking',
                    'columns' => [
                        'Situatie',
                        'Voor de hand liggende oplossing',
                        'Let op',
                    ],
                    'rows' => [
                        [
                            'Huurwoning, boren niet toegestaan',
                            'Montage met tape',
                            'Tape houdt niet op een stoffig, vochtig of erg warm oppervlak',
                        ],
                        [
                            'Vleugel van een glazen balkon',
                            'Montage met haken of tape',
                            'Sommige fabrikanten raden schroeven af op isolerende profielen',
                        ],
                        [
                            'Vaak geopend draaikiepraam',
                            'Plisségordijnsysteem met frame',
                            'Het gordijn beweegt mee met de vleugel',
                        ],
                        [
                            'Balkonuitgang, schuifpui',
                            'Verticaal systeem',
                            'Het gordijn schuift opzij, de doorgang blijft vrij',
                        ],
                        [
                            'Dakraam',
                            'Schuin systeem',
                            'Zijdraden houden de stof evenwijdig aan de helling',
                        ],
                        [
                            'Glazen dak, serre',
                            'Plafondsysteem',
                            'Zijdraden houden de stof dicht bij het glas',
                        ],
                        [
                            'Boog, cirkel, ellips',
                            'Rond of ovaal systeem',
                            'Vast paneel; ovaal op mal gesneden',
                        ],
                        [
                            'Glas dat geen stof mag vangen',
                            'Systeem tussen het glas',
                            'Het mechanisme werkt binnen het isolatieglas',
                        ],
                        [
                            'Bediening op afstand gewenst',
                            'Gemotoriseerde montage',
                            'De vaste 230 V-aansluiting legt een erkend elektricien aan',
                        ],
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Hoe stof het licht regelt',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Lichtdoorlatendheid kent drie klassen: vitrage, halfverduisterend en volledig verduisterend. De klasse bepaalt hoe licht een vertrek overdag blijft. \'s Avonds verschuift het evenwicht. Brandt binnen een lamp, dan is de ruimte achter een <a href="/nl/vitrage-plissegordijnen/">vitrageweefsel</a> van buiten te zien. Wie \'s nachts privacy zoekt, kiest daarom het <a href="/nl/dag-en-nacht-plisse-gordijnen/">dag-en-nachtmodel</a>. Dat combineert twee doeken in één mechaniek. Zelfs het donkerste weefsel kan <em>een dunne lichtstreep</em> langs de randen doorlaten. De oorzaak is hoe de plooien tegen de ruit liggen. Warmte vraagt om een andere structuur. <a href="/nl/honingraat-plisse-gordijnen/">Honingraatcellen</a> vormen een extra luchtlaag bij het glas. Een stalenenvelop toont de echte kleur in de hand in plaats van op een scherm.</p>',
                ],
                [
                    'type' => 'table',
                    'caption' => 'Stoffamilies in één oogopslag',
                    'columns' => [
                        'Stof',
                        'Verhouding tot licht',
                        'Waar hij uitblinkt',
                    ],
                    'rows' => [
                        [
                            'Vitrage',
                            'Filtert licht; buiten blijft vaag zichtbaar',
                            'Woonkamer met uitzicht, keuken, werkhoek',
                        ],
                        [
                            'Effen',
                            'Eenkleurig vlak; doorlaatbaarheid hangt af van de stof',
                            'Kamer waar de tint bij het kozijn moet passen',
                        ],
                        [
                            'Verduisterend',
                            'Lichtdichte coating of meerdere lagen',
                            'Slaapkamer, babykamer, thuisbioscoop',
                        ],
                        [
                            'Dag en nacht',
                            'Twee stoffen bewegen los van elkaar',
                            'Kamer met licht overdag en privacy \'s avonds',
                        ],
                        [
                            'Honingraat',
                            'Luchtcellen vormen een laag voor het glas',
                            'Glas dat warmte-isolatie nodig heeft',
                        ],
                        [
                            'Duette',
                            'Honingraatstructuur en vitrage werken samen',
                            'Geïsoleerde kamer die licht moet blijven',
                        ],
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'De meetfouten die het vaakst voorkomen',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>Eén verkeerd genoteerd cijfer volstaat: het netst gesneden gordijn past dan niet in zijn kozijn. Het gevolg weegt zwaar. Artikel 15 van de Turkse verordening op overeenkomsten op afstand is duidelijk. Maatwerk valt <strong>buiten het herroepingsrecht</strong>. Ook bij een foutloos product is van gedachten veranderen geen retourreden. Daarom vindt de controle vóór het snijden plaats. De lijst hieronder bundelt de punten waarvoor de <a href="/nl/meetgids/">meetgids</a> waarschuwt. Bij twijfel helpt de <a href="/nl/gratis-meetondersteuning/">meetondersteuning</a> al vóór de aankoop. In de serviceprovincies noteert een monteur de waarden. Gebruik een metalen rolmaat; een lintmeter rekt uit en misleidt.</p>',
                ],
                [
                    'type' => 'list',
                    'ordered' => false,
                    'items' => [
                        'De breedte op één punt meten in plaats van drie: boven, midden, onder.',
                        'Bij montage in de dagkant speling toevoegen; het gordijn past dan misschien niet.',
                        'De diepte van de dagkant niet vergelijken met de minimale inbouwdiepte op de productpagina.',
                        'Millimeters invullen waar centimeters gevraagd worden, of breedte en hoogte verwisselen.',
                        'Obstakels zoals grepen, sloten of radiatoren niet noteren.',
                        'Twee naast elkaar liggende ramen één keer meten; ze kunnen enkele millimeters verschillen.',
                    ],
                ],
                [
                    'type' => 'heading',
                    'level' => 2,
                    'text' => 'Levering en montage: twee routes',
                ],
                [
                    'type' => 'paragraph',
                    'text' => '<p>De verzending dekt het hele land. Op deze route meet en monteert de koper zelf, met de meegeleverde handleiding. In {service_province_count} provincies ligt het anders. In {service_provinces} kan een team langskomen voor inspectie, opmeting en <a href="/nl/gratis-montage/">montage</a>. De verwachte leverdatum staat op de productpagina, in de winkelwagen en bij het afrekenen. Ook de orderbevestiging noemt hem. De productie start na de betaling; met een geboekt meetbezoek volgt het snijden op dat bezoek. Het pakket controleer je bij de overdracht in het bijzijn van de koerier. Ook de wettelijke bovengrens is helder. Bij de verkoop van goederen geldt maximaal dertig dagen na ontvangst van de bestelling.</p>',
                ],
            ],
        ],
    ];

    /**
     * locale => column => [text before, new text]
     *
     * @var array<string, array<string, array{0: string, 1: string}>>
     */
    private const array META = [
        'tr' => [
            'meta_title' => [
                'Plise Perde | Cam Balkon Perde Modelleri',
                'Plise Perde | Ölçüye Özel Üretim, Anında Fiyat',
            ],
            'meta_description' => [
                'Plise Perde ile cam balkonunuza uygun, ölçüye özel üretilen perde modellerini keşfedin; rengi ve kumaşı seçin, ölçünüzü girin, fiyatı anında görün.',
                'Ölçüye özel plise perde siparişi: en ve boyu girin, fiyatı anında görün. Pencere ve cam balkon için sistem, montaj ve kumaşı seçin; kargo 81 ile ulaşır.',
            ],
        ],
        'en' => [
            'meta_title' => [
                'Plise Perde | Pleated Blinds for Glass Balconies',
                'Plise Perde | Made-to-Measure Pleated Blinds, Instant Price',
            ],
            'meta_description' => [
                'Plise Perde makes pleated blinds to your exact size for glass balconies and windows. Choose colour and fabric, enter your size and see the price at once.',
                'Order made-to-measure pleated blinds: enter width and height, see the price at once. Choose system, mounting and fabric for windows and glass balconies.',
            ],
        ],
        'de' => [
            'meta_title' => [
                'Plise Perde | Plissees für Glasbalkone nach Maß',
                'Plise Perde | Plissees nach Maß mit Sofortpreis',
            ],
            'meta_description' => [
                'Plise Perde fertigt Plissees nach Maß für Glasbalkone und Fenster. Farbe und Stoff wählen, Breite und Höhe eingeben und den Preis sofort online sehen.',
                'Plissees nach Maß bestellen: Breite und Höhe eingeben, Preis sofort sehen. Wählen Sie System, Montage und Stoff für Fenster oder Glasbalkon.',
            ],
        ],
        'fr' => [
            'meta_title' => [
                'Plise Perde | Stores plissés pour balcons vitrés',
                'Plise Perde | Stores plissés sur mesure, prix immédiat',
            ],
            'meta_description' => [
                'Plise Perde fabrique des stores plissés sur mesure pour balcons vitrés et fenêtres. Choisissez couleur et tissu, entrez vos dimensions et voyez le prix.',
                "Commandez vos stores plissés sur mesure\u{202F}: saisissez largeur et hauteur, voyez le prix aussitôt. Système, pose et tissu pour fenêtres et balcons vitrés.",
            ],
        ],
        'nl' => [
            'meta_title' => [
                'Plise Perde | Plissé gordijnen voor glazen balkons',
                'Plise Perde | Plisségordijnen op maat, direct een prijs',
            ],
            'meta_description' => [
                'Plise Perde maakt plisségordijnen op maat voor glazen balkons en ramen. Kies kleur en stof, voer breedte en hoogte in en zie direct online de prijs.',
                'Plisségordijnen op maat bestellen: vul breedte en hoogte in en zie meteen de prijs. Kies systeem, montage en stof voor ramen en glazen balkons.',
            ],
        ],
    ];

    public function up(): void
    {
        $pageId = Page::query()->where('kind', Page::KIND_HOME)->value('id');

        if ($pageId !== null) {
            foreach (DB::table('page_translations')->where('page_id', $pageId)->get(['id', 'locale', 'content_blocks']) as $row) {
                $this->addArticle($row->id, (string) $row->locale, (string) $row->content_blocks);
            }
        }

        foreach (self::META as $locale => $columns) {
            foreach ($columns as $column => [$before, $after]) {
                DB::table('seo_metadata')->where('route_key', 'home')->where('locale', $locale)->where($column, $before)->update([$column => $after, 'updated_at' => now()]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    private function addArticle(int $id, string $locale, string $stored): void
    {
        $document = json_decode($stored, true);
        $blocks = is_array($document['blocks'] ?? null) ? array_values($document['blocks']) : [];
        $types = array_column($blocks, 'type');

        if ($blocks === [] || ! isset(self::ARTICLES[$locale]) || in_array('article', $types, true)) {
            return;
        }

        $after = array_search('blog', $types, true);
        array_splice($blocks, $after === false ? count($blocks) : $after + 1, 0, HomeBlocks::document([['type' => 'article', ...self::ARTICLES[$locale]]])['blocks']);
        DB::table('page_translations')->where('id', $id)->update(['content_blocks' => json_encode(['blocks' => $blocks] + $document, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
    }

    /** Forward only: the editor may change or remove the article and the meta texts in the panel. */
    public function down(): void {}
};
