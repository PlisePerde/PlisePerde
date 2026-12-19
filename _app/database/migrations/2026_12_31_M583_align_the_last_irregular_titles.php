<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The last irregular titles of the title review (user decision 18.12.2026, ADR-0848, ADR-0849): the brands hub and the FENETRE brand
 * set their parts apart with the pipe in every language; Sultangazi and Zeytinburnu follow the "{Place} Plise Perde: …" pattern of
 * every other region; the price calculator writes "KDV Dâhil" as the Turkish spelling rule does; Çiftlikköy names its houses as the
 * other Yalova districts do, still a parcel region; the Duette and voile day-night blind fits 60 characters. Only a title that still
 * reads as before is changed, so an editor's later wording is kept.
 */
return new class extends Migration
{
    /** @var array<string, string> */
    private const array TITLES = [
        'Markalar — Plise Perde Markalarımız ve Ürünleri' => 'Markalar | Plise Perde Markalarımız ve Ürünleri',
        'Brands — Pleated Blind Brands and Products' => 'Brands | Pleated Blind Brands and Products',
        'Marken — Plissee-Marken und ihre Produkte' => 'Marken | Plissee-Marken und ihre Produkte',
        'Marques — Marques de stores plissés et produits' => 'Marques | Marques de stores plissés et produits',
        'Merken — Plisségordijnmerken en hun producten' => 'Merken | Plisségordijnmerken en hun producten',
        'FENETRE — Plise Perde Sistemleri' => 'FENETRE | Plise Perde Sistemleri',
        'FENETRE — Pleated Blind Systems' => 'FENETRE | Pleated Blind Systems',
        'FENETRE — Maßgefertigte Plissee-Systeme' => 'FENETRE | Maßgefertigte Plissee-Systeme',
        'FENETRE — Systèmes de stores plissés' => 'FENETRE | Systèmes de stores plissés',
        'FENETRE — Plisségordijnsystemen' => 'FENETRE | Plisségordijnsystemen',
        'Plise Perde Fiyat Hesaplama {year}: Ölçüden KDV Dahil Tutara' => 'Plise Perde Fiyat Hesaplama {year}: Ölçüden KDV Dâhil Tutara',
        'Düet & Tül Gece-Gündüz Çiftli Plise Perde: Ölçüye Özel Üretim' => 'Düet & Tül Gece-Gündüz Çiftli Plise Perde: Ölçüye Özel',
        'Sultangazi Ölçüye Özel Plise Perde ve Ücretsiz Keşif' => 'Sultangazi Plise Perde: Ücretsiz Keşif ve Yerinde Ölçü',
        'Zeytinburnu Ölçüye Özel Plise Perde ve Keşif' => 'Zeytinburnu Plise Perde: Yerinde Ölçü ve Keşif',
        'Çiftlikköy Plise Perde: Ölçüye Özel, Kargoyla Teslim' => 'Çiftlikköy Plise Perde: Bahçeli Evlere Ölçüye Özel',
    ];

    public function up(): void
    {
        foreach (self::TITLES as $before => $after) {
            DB::table('seo_metadata')->where('meta_title', $before)->update(['meta_title' => $after, 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: an old title is not written back. */
    public function down(): void {}
};
