<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The footer description (14.12.2026, owner's request) grows to about twice its length: how the order is made, what helps the
 * decision, how it arrives. A language whose text was already changed in the panel is kept.
 */
return new class extends SettingsMigration
{
    private const array FIRST = [
        'tr' => 'Ölçüye özel plise perde üretimi. Ölçü rehberi, anında fiyat, kargoyla teslim ve evde kurulum.',
        'en' => 'Made-to-measure pleated blinds. Measuring guide, instant price, delivery by parcel and installation at home.',
        'de' => 'Plissees nach Maß. Messanleitung, sofortiger Preis, Lieferung per Paket und Montage zu Hause.',
        'fr' => 'Stores plissés sur mesure. Guide de mesure, prix immédiat, livraison par colis et pose à la maison.',
        'nl' => 'Plisségordijnen op maat. Meetgids, direct de prijs, levering per pakket en montage thuis.',
    ];

    private const array LONGER = [
        'tr' => 'Ölçüye özel plise perde, girdiğiniz ebatlara göre sipariş üzerine üretilir. Ölçü rehberi ve anında fiyat kararı kolaylaştırır. Türkiye genelinde kargoyla teslim edilir; evde kurulum, hizmet verilen bölgelerde randevuyla yapılır.',
        'en' => 'Made-to-measure pleated blinds, produced to order from the sizes you enter. The measuring guide and instant price make the decision easier. Delivery by parcel across Turkey; installation at home by appointment in the service areas.',
        'de' => 'Plissees nach Maß, auf Bestellung nach den von Ihnen eingegebenen Maßen gefertigt. Messanleitung und Sofortpreis erleichtern die Entscheidung. Lieferung per Paket in die ganze Türkei; Montage zu Hause nach Terminvereinbarung in den Servicegebieten.',
        'fr' => "Stores plissés sur mesure, fabriqués sur commande selon les dimensions que vous saisissez. Le guide de mesure et le prix immédiat facilitent la décision. Livraison par colis dans toute la Turquie\u{202F}; pose à domicile sur rendez-vous dans les zones desservies.",
        'nl' => 'Plisségordijnen op maat, op bestelling gemaakt volgens de maten die u invoert. De meetgids en directe prijs maken de keuze eenvoudiger. Levering per pakket in heel Turkije; montage thuis op afspraak in de servicegebieden.',
    ];

    public function up(): void
    {
        $this->migrator->update('general.footer_description', fn (mixed $texts): array => $this->swap((array) $texts, self::FIRST, self::LONGER));
    }

    public function down(): void
    {
        $this->migrator->update('general.footer_description', fn (mixed $texts): array => $this->swap((array) $texts, self::LONGER, self::FIRST));
    }

    /**
     * @param  array<array-key, mixed>  $texts
     * @param  array<string, string>  $from
     * @param  array<string, string>  $to
     * @return array<array-key, mixed>
     */
    private function swap(array $texts, array $from, array $to): array
    {
        foreach ($from as $locale => $text) {
            if (($texts[$locale] ?? null) === $text) {
                $texts[$locale] = $to[$locale];
            }
        }

        return $texts;
    }
};
