<?php

declare(strict_types=1);

use App\Settings\GeneralSettings;
use App\ValueObjects\SeoTarget;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Gives every public legal text (policies and contracts, their two group pages included) its own search fields: a title of 30 to 55
 * characters and a description of 140 to 155, both opening with the page name, in every language. The fields live in `seo_metadata`
 * under `legal:{code}`, so the panel edits them on the legal text. A row is written only while it is missing or breaks a rule, so
 * text an editor has already corrected is never overwritten.
 */
return new class extends Migration
{
    private const array SEPARATORS = [' ', ',', ':', "\u{202F}", "\u{00A0}"];

    /** @var array<string, string> "locale|code" => title, for the names whose plain "name | brand" form is outside 30 to 55 characters */
    private const array TITLES = [
        'tr|contracts_index' => 'Sözleşmelerimiz: Satış, Üyelik ve Kullanım Şartları',
        'en|contracts_index' => 'Our Contracts: Sales, Membership and Usage Terms',
        'de|contracts_index' => 'Unsere Verträge: Kauf, Mitgliedschaft und Nutzung',
        'fr|contracts_index' => "Nos contrats\u{202F}: vente, adhésion et utilisation",
        'nl|contracts_index' => 'Onze contracten: verkoop, lidmaatschap en gebruik',
        'en|site_terms' => 'Terms of Use: Rules for Using Our Website',
        'fr|order_terms' => 'Conditions de commande et de fabrication sur mesure',
        'nl|measurement_info' => 'Meetinformatie: Plisségordijn Correct Opmeten',
        'tr|policies_index' => 'Politikalarımız: Gizlilik, İade ve Teslimat',
        'en|policies_index' => 'Our Policies: Privacy, Returns and Delivery',
        'fr|policies_index' => "Nos politiques\u{202F}: confidentialité, retours, livraison",
        'nl|policies_index' => 'Ons beleid: privacy, retour en levering',
        'fr|return_policy' => 'Droit de retour, d’échange et de rétractation',
        'en|privacy_policy' => 'Privacy Policy: How We Protect Your Data',
        'nl|privacy_policy' => 'Privacybeleid: Zo gaan wij met uw gegevens om',
        'en|cookie_policy' => 'Cookie Policy: Cookies Used on Our Website',
        'nl|cookie_policy' => 'Cookiebeleid: Cookies op onze website uitgelegd',
        'tr|explicit_consent_text' => 'Açık Rıza Metni: Kişisel Veri İşleme Onayı',
        'de|marketing_consent_text' => 'Einwilligung in elektronische Werbenachrichten',
        'fr|marketing_consent_text' => 'Consentement aux messages électroniques commerciaux',
        'nl|marketing_consent_text' => 'Toestemming voor commerciële elektronische berichten',
    ];

    public function up(): void
    {
        $brand = trim((string) app(GeneralSettings::class)->brand_name);

        foreach (array_keys(config()->array('legal.pages')) as $code) {
            foreach (array_keys(config()->array('legal.pages.'.$code)) as $locale) {
                if (! DB::table('locales')->where('code', $locale)->exists()) {
                    continue;
                }

                $name = (string) __('store.legal.documents.'.$code, [], $locale);
                $title = self::TITLES[$locale.'|'.$code] ?? ($brand === '' ? $name : $name.' | '.$brand);
                $description = (string) __('store.legal.descriptions.'.$code, [], $locale);
                $key = SeoTarget::LEGAL_PREFIX.$code;
                $row = DB::table('seo_metadata')->where('route_key', $key)->where('locale', $locale);
                $current = (clone $row)->first(['meta_title', 'meta_description']);

                if ($current === null) {
                    DB::table('seo_metadata')->insert(['route_key' => $key, 'locale' => $locale, 'meta_title' => $title, 'meta_description' => $description]);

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
                    $row->update($changes);
                }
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
