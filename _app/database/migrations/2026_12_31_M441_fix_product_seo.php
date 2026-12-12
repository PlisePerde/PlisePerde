<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Product pages (the coloured pleated and honeycomb blinds, every language): the search title (30 to 55 characters) and description
 * (140 to 155) open with the product name and name the colour's character, the size rule and the free swatch. The white pleated blind
 * is left to its own review. A search row that already fits is left alone, so a text an editor has corrected stays.
 */
return new class extends Migration
{
    private const array SEPARATORS = [' ', ',', ':', "\u{202F}", "\u{00A0}"];

    /** @var list<array{string, string, string, string}> */
    private const array TEXTS = [
        ['vizon-plise-perde', 'de', 'Taupe Plissee: Maßanfertigung, Sofortpreis', 'Taupe Plissee: ein warmer, erdiger Ton zwischen Grau und Beige. Nach Maß gefertigt; Breite und Höhe eingeben, Preis sofort sehen und Muster anfordern.'],
        ['vizon-plise-perde', 'en', 'Taupe Pleated Blind: Made to Measure, Instant Price', 'Taupe Pleated Blind: a warm, earthy shade between gray and beige. Made to your size; enter width and height to see the price and order a free swatch.'],
        ['vizon-plise-perde', 'fr', 'Store plissé taupe : sur mesure, prix immédiat', 'Store plissé taupe : une teinte chaude et terreuse entre gris et beige. Fabriqué à vos dimensions ; saisissez largeur et hauteur, voyez le prix.'],
        ['vizon-plise-perde', 'nl', 'Taupe plisségordijn: op maat, direct de prijs', 'Taupe plisségordijn: een warme, aardse tint tussen grijs en beige. Op maat gemaakt; voer breedte en hoogte in, zie de prijs en vraag een monster aan.'],
        ['vizon-plise-perde', 'tr', 'Vizon Plise Perde: Ölçüye Özel, Anında Fiyat', 'Vizon Plise Perde: gri ile bej arasında sıcak, topraksı bir ton. Ölçünüze göre üretilir; en ve boyu girin, fiyatı hemen görün ve ücretsiz numune isteyin.'],
        ['antrasit-plise-perde', 'de', 'Anthrazit Plissee: Maßanfertigung, Sofortpreis', 'Anthrazit Plissee: ein Dunkelgrau nahe Schwarz, das dem Fenster eine klare, moderne Linie gibt. Nach Maß gefertigt; kostenloses Stoffmuster möglich.'],
        ['antrasit-plise-perde', 'en', 'Anthracite Pleated Blind: Made to Measure', 'Anthracite Pleated Blind: a dark gray close to black that gives the window a clean, modern line. Made to your size; see the price right away.'],
        ['antrasit-plise-perde', 'fr', 'Store plissé anthracite : sur mesure, prix immédiat', 'Store plissé anthracite : un gris foncé proche du noir qui donne à la fenêtre une ligne nette et moderne. Fabriqué à vos dimensions, prix immédiat.'],
        ['antrasit-plise-perde', 'nl', 'Antraciet plisségordijn: op maat, direct de prijs', 'Antraciet plisségordijn: een donkergrijs dicht bij zwart dat het raam een strakke, moderne lijn geeft. Op maat gemaakt; gratis monster op aanvraag.'],
        ['antrasit-plise-perde', 'tr', 'Antrasit Plise Perde: Ölçüye Özel, Anında Fiyat', 'Antrasit Plise Perde: siyaha yakın koyu gri tonuyla pencereye net, modern bir çizgi verir. Ölçünüze göre üretilir; en ve boyu girin, fiyatı hemen görün.'],
        ['bej-plise-perde', 'de', 'Beige Plissee: Maßanfertigung, Sofortpreis', 'Beige Plissee: ein warmer, neutraler Ton, der zu cremefarbenen Wänden und hellem Holz passt. Nach Maß gefertigt; kostenloses Stoffmuster möglich.'],
        ['bej-plise-perde', 'en', 'Beige Pleated Blind: Made to Measure, Instant Price', 'Beige Pleated Blind: a warm, neutral shade that suits cream walls and light wood. Made to your size; enter width and height to see the price.'],
        ['bej-plise-perde', 'fr', 'Store plissé beige : sur mesure, prix immédiat', 'Store plissé beige : une teinte chaude et neutre qui s’accorde aux murs crème et au bois clair. Fabriqué à vos dimensions ; échantillon gratuit.'],
        ['bej-plise-perde', 'nl', 'Beige plisségordijn: op maat, direct de prijs', 'Beige plisségordijn: een warme, neutrale tint die past bij crèmekleurige muren en licht hout. Op maat gemaakt; voer breedte en hoogte in en zie de prijs.'],
        ['bej-plise-perde', 'tr', 'Bej Plise Perde: Ölçüye Özel, Anında Fiyat', 'Bej Plise Perde: sıcak ve nötr tonuyla krem duvarlara ve açık ahşaba uyar. Ölçünüze göre üretilir, fiyatı hemen görün; ücretsiz numune isteyin.'],
        ['bronz-plise-perde', 'de', 'Bronze Plissee: Maßanfertigung, Sofortpreis', 'Bronze Plissee: ein warmer, leicht metallischer Ton, Braun mit goldenem Einschlag. Nach Maß gefertigt; Breite und Höhe eingeben, Preis sofort sehen.'],
        ['bronz-plise-perde', 'en', 'Bronze Pleated Blind: Made to Measure, Instant Price', 'Bronze Pleated Blind: a warm, slightly metallic shade, brown leaning toward gold. Made to your size; enter width and height to see the price.'],
        ['bronz-plise-perde', 'fr', 'Store plissé bronze : sur mesure, prix immédiat', 'Store plissé bronze : une teinte chaude, légèrement métallique, un brun tirant vers l’or. Fabriqué à vos dimensions ; saisissez vos mesures, voyez le prix.'],
        ['bronz-plise-perde', 'nl', 'Brons plisségordijn: op maat, direct de prijs', 'Brons plisségordijn: een warme, licht metaalachtige tint, bruin met een gouden zweem. Op maat gemaakt; voer breedte en hoogte in en zie de prijs.'],
        ['bronz-plise-perde', 'tr', 'Bronz Plise Perde: Ölçüye Özel, Anında Fiyat', 'Bronz Plise Perde: kahverenginin altın tonuna yaklaşan sıcak, metalik bir renk. Ölçünüze göre üretilir; en ve boyu girin, fiyatı hemen görün.'],
        ['ekru-plise-perde', 'de', 'Ecru Plissee: Maßanfertigung, Sofortpreis', 'Ecru Plissee: die weiche, cremige Seite von Weiß, passend zu natürlichen Texturen. Nach Maß gefertigt; Breite und Höhe eingeben, Preis sofort sehen.'],
        ['ekru-plise-perde', 'en', 'Ecru Pleated Blind: Made to Measure, Instant Price', 'Ecru Pleated Blind: the soft, cream-leaning side of white, suited to natural textures. Made to your size; enter width and height to see the price.'],
        ['ekru-plise-perde', 'fr', 'Store plissé écru : sur mesure, prix immédiat', 'Store plissé écru : le côté doux et crémeux du blanc, adapté aux matières naturelles. Fabriqué à vos dimensions ; saisissez vos mesures, voyez le prix.'],
        ['ekru-plise-perde', 'nl', 'Ecru plisségordijn: op maat, direct de prijs', 'Ecru plisségordijn: de zachte, crèmekleurige kant van wit, passend bij natuurlijke texturen. Op maat gemaakt; voer breedte en hoogte in en zie de prijs.'],
        ['ekru-plise-perde', 'tr', 'Ekru Plise Perde: Ölçüye Özel, Anında Fiyat', 'Ekru Plise Perde: beyazın yumuşak, krem yönlü hali; doğal dokulu odalara uyar. Ölçünüze göre üretilir; en ve boyu girin, fiyatı hemen görün.'],
        ['gri-plise-perde', 'de', 'Grau Plissee: Maßanfertigung, Sofortpreis', 'Grau Plissee: ein vielseitiger Neutralton für jeden Raum, vom Büro bis zum Wohnzimmer. Nach Maß gefertigt; Breite und Höhe eingeben, Preis sofort sehen.'],
        ['gri-plise-perde', 'en', 'Gray Pleated Blind: Made to Measure, Instant Price', 'Gray Pleated Blind: a flexible neutral that fits every space, from office to living room. Made to your size; enter width and height to see the price.'],
        ['gri-plise-perde', 'fr', 'Store plissé gris : sur mesure, prix immédiat', 'Store plissé gris : un neutre polyvalent qui convient à toutes les pièces, du bureau au salon. Fabriqué à vos dimensions ; échantillon gratuit.'],
        ['gri-plise-perde', 'nl', 'Grijs plisségordijn: op maat, direct de prijs', 'Grijs plisségordijn: een veelzijdig neutraal die in elke ruimte past, van kantoor tot woonkamer. Op maat gemaakt; gratis monster op aanvraag.'],
        ['gri-plise-perde', 'tr', 'Gri Plise Perde: Ölçüye Özel, Anında Fiyat', 'Gri Plise Perde: esnek nötr tonuyla ofisten salona her mekâna uyar. Ölçünüze göre üretilir; en ve boyu girip fiyatı hemen görün, numune isteyin.'],
        ['kahverengi-plise-perde', 'de', 'Braun Plissee: Maßanfertigung, Sofortpreis', 'Braun Plissee: ein klassischer Ton, der an Holz und Kaffee erinnert und Wärme bringt. Nach Maß gefertigt; Breite und Höhe eingeben, Preis sofort sehen.'],
        ['kahverengi-plise-perde', 'en', 'Brown Pleated Blind: Made to Measure, Instant Price', 'Brown Pleated Blind: a classic shade that recalls wood and coffee and adds warmth. Made to your size; enter width and height to see the price.'],
        ['kahverengi-plise-perde', 'fr', 'Store plissé marron : sur mesure, prix immédiat', 'Store plissé marron : une teinte classique qui rappelle le bois et le café et apporte de la chaleur. Fabriqué à vos dimensions, prix immédiat.'],
        ['kahverengi-plise-perde', 'nl', 'Bruin plisségordijn: op maat, direct de prijs', 'Bruin plisségordijn: een klassieke tint die aan hout en koffie doet denken en warmte brengt. Op maat gemaakt; voer breedte en hoogte in en zie de prijs.'],
        ['kahverengi-plise-perde', 'tr', 'Kahverengi Plise Perde: Ölçüye Özel, Anında Fiyat', 'Kahverengi Plise Perde: ahşabı ve kahveyi çağrıştıran klasik tonuyla odaya sıcaklık katar. Ölçünüze göre üretilir; en ve boyu girin, fiyatı hemen görün.'],
        ['kirmizi-plise-perde', 'de', 'Rot Plissee: Maßanfertigung, Sofortpreis', 'Rot Plissee: ein kräftiger Akzent in neutralen Räumen. Nach Maß gefertigt; Breite und Höhe eingeben, Preis sofort sehen und Muster anfordern.'],
        ['kirmizi-plise-perde', 'en', 'Red Pleated Blind: Made to Measure, Instant Price', 'Red Pleated Blind: a strong accent in neutral rooms. Made to your size; enter your width and height to see the price at once, and order a free swatch.'],
        ['kirmizi-plise-perde', 'fr', 'Store plissé rouge : sur mesure, prix immédiat', 'Store plissé rouge : un accent fort dans les pièces aux tons neutres. Fabriqué à vos dimensions ; saisissez largeur et hauteur, voyez le prix.'],
        ['kirmizi-plise-perde', 'nl', 'Rood plisségordijn: op maat, direct de prijs', 'Rood plisségordijn: een krachtig accent in neutrale kamers. Op maat gemaakt; voer breedte en hoogte in, zie de prijs en vraag een gratis monster aan.'],
        ['kirmizi-plise-perde', 'tr', 'Kırmızı Plise Perde: Ölçüye Özel, Anında Fiyat', 'Kırmızı Plise Perde: nötr odalarda güçlü bir vurgu noktası oluşturur. Ölçünüze göre üretilir; en ve boyu girin, fiyatı hemen görün, numune isteyin.'],
        ['koyu-gri-plise-perde', 'de', 'Dunkelgrau Plissee: Maßanfertigung, Sofortpreis', 'Dunkelgrau Plissee: tiefer als Grau und weicher als Anthrazit für einen ernsten, aber nicht harten Look. Nach Maß gefertigt, Preis sofort sichtbar.'],
        ['koyu-gri-plise-perde', 'en', 'Dark Gray Pleated Blind: Made to Measure, Instant Price', 'Dark Gray Pleated Blind: deeper than gray and softer than anthracite, for a serious but not harsh look. Made to your size; see the price right away.'],
        ['koyu-gri-plise-perde', 'fr', 'Store plissé gris foncé : sur mesure, prix immédiat', 'Store plissé gris foncé : plus profond que le gris et plus doux que l’anthracite, pour un style sérieux sans dureté. Fabriqué à vos dimensions.'],
        ['koyu-gri-plise-perde', 'nl', 'Donkergrijs plisségordijn: op maat, direct de prijs', 'Donkergrijs plisségordijn: dieper dan grijs en zachter dan antraciet, voor een serieuze maar niet harde look. Op maat gemaakt, direct de prijs.'],
        ['koyu-gri-plise-perde', 'tr', 'Koyu Gri Plise Perde: Ölçüye Özel, Anında Fiyat', 'Koyu Gri Plise Perde: griden derin, antrasitten yumuşak bir tonla ağırbaşlı görünüm verir. Ölçünüze göre üretilir; en ve boyu girin, fiyatı hemen görün.'],
        ['pembe-plise-perde', 'de', 'Rosa Plissee: Maßanfertigung, Sofortpreis', 'Rosa Plissee: ein weicher, fröhlicher Farbtupfer für Kinder- und Jugendzimmer. Nach Maß gefertigt; Breite und Höhe eingeben, Preis sofort sehen.'],
        ['pembe-plise-perde', 'en', 'Pink Pleated Blind: Made to Measure, Instant Price', 'Pink Pleated Blind: a soft, cheerful touch of colour for children’s and teens’ rooms. Made to your size; enter width and height to see the price.'],
        ['pembe-plise-perde', 'fr', 'Store plissé rose : sur mesure, prix immédiat', 'Store plissé rose : une touche de couleur douce et joyeuse pour les chambres d’enfant et d’ado. Fabriqué à vos dimensions ; échantillon gratuit.'],
        ['pembe-plise-perde', 'nl', 'Roze plisségordijn: op maat, direct de prijs', 'Roze plisségordijn: een zachte, vrolijke kleurtoets voor kinder- en tienerkamers. Op maat gemaakt; voer breedte en hoogte in en zie de prijs.'],
        ['pembe-plise-perde', 'tr', 'Pembe Plise Perde: Ölçüye Özel, Anında Fiyat', 'Pembe Plise Perde: çocuk ve genç odalarına yumuşak, neşeli bir renk dokunuşu katar. Ölçünüze göre üretilir; en ve boyu girin, fiyatı hemen görün.'],
        ['siyah-plise-perde', 'de', 'Schwarz Plissee: Maßanfertigung, Sofortpreis', 'Schwarz Plissee: die grafischste Farbe, die das Fenster scharf einrahmt. Nach Maß gefertigt, Preis sofort sichtbar; kostenloses Muster anfordern.'],
        ['siyah-plise-perde', 'en', 'Black Pleated Blind: Made to Measure, Instant Price', 'Black Pleated Blind: the most graphic colour, framing the window sharply. Made to your size; see the price right away and order a free swatch.'],
        ['siyah-plise-perde', 'fr', 'Store plissé noir : sur mesure, prix immédiat', 'Store plissé noir : la couleur la plus graphique, qui encadre nettement la fenêtre. Fabriqué à vos dimensions ; saisissez vos mesures, voyez le prix.'],
        ['siyah-plise-perde', 'nl', 'Zwart plisségordijn: op maat, direct de prijs', 'Zwart plisségordijn: de meest grafische kleur, die het raam scherp omlijst. Op maat gemaakt; voer breedte en hoogte in en zie direct de prijs.'],
        ['siyah-plise-perde', 'tr', 'Siyah Plise Perde: Ölçüye Özel, Anında Fiyat', 'Siyah Plise Perde: pencereyi keskin bir çerçeve gibi gösteren en grafik renktir. Ölçünüze göre üretilir; en ve boyu girin, fiyatı hemen görün.'],
        ['turuncu-plise-perde', 'de', 'Orange Plissee: Maßanfertigung, Sofortpreis', 'Orange Plissee: bringt Energie in lebendige Räume wie Küche und Kinderzimmer. Nach Maß gefertigt; Breite und Höhe eingeben, Preis sofort sehen.'],
        ['turuncu-plise-perde', 'en', 'Orange Pleated Blind: Made to Measure, Instant Price', 'Orange Pleated Blind: adds energy to lively spaces such as the kitchen and children’s room. Made to your size; enter width and height to see the price.'],
        ['turuncu-plise-perde', 'fr', 'Store plissé orange : sur mesure, prix immédiat', 'Store plissé orange : apporte de l’énergie aux pièces vivantes comme la cuisine et la chambre d’enfant. Fabriqué à vos dimensions, prix immédiat.'],
        ['turuncu-plise-perde', 'nl', 'Oranje plisségordijn: op maat, direct de prijs', 'Oranje plisségordijn: brengt energie in levendige ruimtes zoals keuken en kinderkamer. Op maat gemaakt; voer breedte en hoogte in en zie de prijs.'],
        ['turuncu-plise-perde', 'tr', 'Turuncu Plise Perde: Ölçüye Özel, Anında Fiyat', 'Turuncu Plise Perde: mutfak ve çocuk odası gibi canlı alanlara enerji katar. Ölçünüze göre üretilir, fiyatı hemen görün; ücretsiz numune isteyin.'],
        ['beyaz-honeycomb-perde', 'de', 'Weiß Wabenplissee: Maßanfertigung, Sofortpreis', 'Weiß Wabenplissee: die Wabenstruktur bildet vor dem Glas eine Luftschicht und unterstützt die Dämmung. Nach Maß gefertigt, Preis sofort sichtbar.'],
        ['beyaz-honeycomb-perde', 'en', 'White Honeycomb Blind: Made to Measure, Instant Price', 'White Honeycomb Blind: its cell structure forms an air layer in front of the glass and helps with insulation. Made to your size; see the price right away.'],
        ['beyaz-honeycomb-perde', 'fr', "Store nid d'abeille blanc : sur mesure, prix immédiat", "Store nid d'abeille blanc : sa structure alvéolée forme une couche d’air devant la vitre et aide l’isolation. Fabriqué à vos dimensions, prix immédiat."],
        ['beyaz-honeycomb-perde', 'nl', 'Wit honingraatgordijn: op maat, direct de prijs', 'Wit honingraatgordijn: de celstructuur vormt een luchtlaag voor het glas en helpt bij isolatie. Op maat gemaakt; voer breedte en hoogte in en zie de prijs.'],
        ['beyaz-honeycomb-perde', 'tr', 'Beyaz Honeycomb Perde: Ölçüye Özel, Anında Fiyat', 'Beyaz Honeycomb Perde: petek yapısıyla cam önünde hava katmanı oluşturur, ısı yalıtımına yardımcı olur. Ölçünüze göre üretilir, fiyatı hemen görün.'],
        ['bej-honeycomb-perde', 'de', 'Beige Wabenplissee: Maßanfertigung, Sofortpreis', 'Beige Wabenplissee: ein warmer, neutraler Ton mit der Luftschicht eines Wabenstoffs. Nach Maß gefertigt; Breite und Höhe eingeben, Preis sofort sehen.'],
        ['bej-honeycomb-perde', 'en', 'Beige Honeycomb Blind: Made to Measure, Instant Price', 'Beige Honeycomb Blind: a warm, neutral tone combined with the air layer of a cellular fabric. Made to your size; enter width and height to see the price.'],
        ['bej-honeycomb-perde', 'fr', "Store nid d'abeille beige : sur mesure, prix immédiat", "Store nid d'abeille beige : une teinte chaude et neutre associée à la couche d’air d’un tissu alvéolé. Fabriqué à vos dimensions, prix immédiat."],
        ['bej-honeycomb-perde', 'nl', 'Beige honingraatgordijn: op maat, direct de prijs', 'Beige honingraatgordijn: een warme, neutrale tint met de luchtlaag van een cellenstof. Op maat gemaakt; voer breedte en hoogte in en zie de prijs.'],
        ['bej-honeycomb-perde', 'tr', 'Bej Honeycomb Perde: Ölçüye Özel, Anında Fiyat', 'Bej Honeycomb Perde: sıcak, nötr tonu petek kumaşın hava katmanıyla birleştirir. Ölçünüze göre üretilir; en ve boyu girin, fiyatı hemen görün.'],
        ['gri-honeycomb-perde', 'de', 'Grau Wabenplissee: Maßanfertigung, Sofortpreis', 'Grau Wabenplissee: schlichte Farbe mit Wabenstruktur, die Wärmeübertragung an großen Fenstern verlangsamen kann. Nach Maß gefertigt, Preis sofort sichtbar.'],
        ['gri-honeycomb-perde', 'en', 'Gray Honeycomb Blind: Made to Measure, Instant Price', 'Gray Honeycomb Blind: a plain colour with a cell structure that helps slow heat transfer on large windows. Made to your size; see the price right away.'],
        ['gri-honeycomb-perde', 'fr', "Store nid d'abeille gris : sur mesure, prix immédiat", "Store nid d'abeille gris : une couleur sobre et une structure alvéolée qui aide à ralentir le transfert de chaleur. Fabriqué à vos dimensions."],
        ['gri-honeycomb-perde', 'nl', 'Grijs honingraatgordijn: op maat, direct de prijs', 'Grijs honingraatgordijn: een rustige kleur met celstructuur die de warmteoverdracht bij grote ramen kan vertragen. Op maat gemaakt, direct de prijs.'],
        ['gri-honeycomb-perde', 'tr', 'Gri Honeycomb Perde: Ölçüye Özel, Anında Fiyat', 'Gri Honeycomb Perde: sade rengi ve petek yapısıyla geniş camlarda ısı geçişini yavaşlatmaya yardımcı olur. Ölçünüze göre üretilir, fiyatı hemen görün.'],
        ['kahverengi-honeycomb-perde', 'de', 'Braun Wabenplissee: Maßanfertigung, Sofortpreis', 'Braun Wabenplissee: eine klassische, warme Farbe mit der Luftschicht eines Wabenstoffs. Nach Maß gefertigt; Breite und Höhe eingeben, Preis sofort sehen.'],
        ['kahverengi-honeycomb-perde', 'en', 'Brown Honeycomb Blind: Made to Measure, Instant Price', 'Brown Honeycomb Blind: a classic, warm colour combined with the air layer of a cellular fabric. Made to your size; enter width and height to see the price.'],
        ['kahverengi-honeycomb-perde', 'fr', "Store nid d'abeille marron : sur mesure, prix immédiat", "Store nid d'abeille marron : une couleur classique et chaude associée à la couche d’air d’un tissu alvéolé. Fabriqué à vos dimensions, prix immédiat."],
        ['kahverengi-honeycomb-perde', 'nl', 'Bruin honingraatgordijn: op maat, direct de prijs', 'Bruin honingraatgordijn: een klassieke, warme kleur met de luchtlaag van een cellenstof. Op maat gemaakt; voer breedte en hoogte in en zie de prijs.'],
        ['kahverengi-honeycomb-perde', 'tr', 'Kahverengi Honeycomb Perde: Ölçüye Özel, Anında Fiyat', 'Kahverengi Honeycomb Perde: klasik sıcak rengi petek yapının hava katmanıyla birleştirir. Ölçünüze göre üretilir; en ve boyu girin, fiyatı hemen görün.'],
        ['antrasit-honeycomb-perde', 'de', 'Anthrazit Wabenplissee: Maßanfertigung, Sofortpreis', 'Anthrazit Wabenplissee: eine dunkelgraue Linie mit der Dämmwirkung einer Wabenstruktur. Nach Maß gefertigt; Breite und Höhe eingeben, Preis sofort sehen.'],
        ['antrasit-honeycomb-perde', 'en', 'Anthracite Honeycomb Blind: Made to Measure', 'Anthracite Honeycomb Blind: a dark gray line combined with the insulating support of a cell structure. Made to your size; see the price right away.'],
        ['antrasit-honeycomb-perde', 'fr', "Store nid d'abeille anthracite : sur mesure", "Store nid d'abeille anthracite : une ligne gris foncé associée au soutien isolant d’une structure alvéolée. Fabriqué à vos dimensions, prix immédiat."],
        ['antrasit-honeycomb-perde', 'nl', 'Antraciet honingraatgordijn: op maat, direct de prijs', 'Antraciet honingraatgordijn: een donkergrijze lijn met de isolerende werking van een celstructuur. Op maat gemaakt; gratis monster op aanvraag.'],
        ['antrasit-honeycomb-perde', 'tr', 'Antrasit Honeycomb Perde: Ölçüye Özel, Anında Fiyat', 'Antrasit Honeycomb Perde: koyu gri hattı petek yapının yalıtım desteğiyle birleşir. Ölçünüze göre üretilir; en ve boyu girin, fiyatı hemen görün.'],
    ];

    public function up(): void
    {
        $locales = DB::table('locales')->pluck('code')->all();

        foreach (self::TEXTS as [$slug, $locale, $title, $description]) {
            $productId = DB::table('slugs')->where('locale', 'tr')->where('slug', $slug)->value('product_id');
            $name = $productId === null ? null : DB::table('product_translations')->where('product_id', $productId)->where('locale', $locale)->value('name');

            if ($name === null || ! in_array($locale, $locales, true)) {
                continue;
            }

            $query = DB::table('seo_metadata')->where('product_id', $productId)->where('locale', $locale);
            $current = $query->first(['meta_title', 'meta_description']);

            if ($current === null) {
                DB::table('seo_metadata')->insert(['product_id' => $productId, 'locale' => $locale, 'meta_title' => $title, 'meta_description' => $description, 'created_at' => now(), 'updated_at' => now()]);

                continue;
            }

            $changes = [];

            if (! $this->fits((string) $current->meta_title, $name, 30, 55)) {
                $changes['meta_title'] = $title;
            }

            if (! $this->fits((string) $current->meta_description, $name, 140, 155)) {
                $changes['meta_description'] = $description;
            }

            if ($changes !== []) {
                $query->update($changes + ['updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // The previous texts broke the rules; nothing is restored.
    }

    private function fits(string $text, string $name, int $min, int $max): bool
    {
        $length = mb_strlen($text);

        return $length >= $min && $length <= $max && str_starts_with($text, $name) && ($text === $name || in_array(mb_substr($text, mb_strlen($name), 1), self::SEPARATORS, true));
    }
};
