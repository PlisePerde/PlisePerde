<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * No title pattern carries more than three service region pages (user decision 18.12.2026, SEO-05d): with the place names masked, the
 * words after the colon form one pattern, and a pattern is used at most three times; the parcel provinces vary the sentence as well as
 * the delivery words. Only a title that still reads as before is changed, so an editor's later wording is kept.
 */
return new class extends Migration
{
    /** @var array<string, string> */
    private const array TITLES = [
        'Adana Plise Perde: Seyhan ve Çukurova\'ya Kargoyla Teslim' => 'Adana Plise Perde: Seyhan ve Çukurova\'daki Evlere Kargo',
        'Adıyaman Plise Perde: Kahta ve Besni\'ye Kargo' => 'Adıyaman Plise Perde: Kahta\'dan Besni\'ye Kapıda Teslim',
        'Afyonkarahisar Plise Perde: Sandıklı ve Bolvadin\'e Kargo' => 'Afyonkarahisar Plise Perde: Sandıklı ve Bolvadin Dâhil Kargo',
        'Ağrı Plise Perde: Patnos ve Doğubayazıt\'a Kargoyla' => 'Ağrı Plise Perde: Patnos, Doğubayazıt ve Eleşkirt\'e Gönderim',
        'Aksaray Plise Perde: Güzelyurt ve Merkeze Kargo ile Teslim' => 'Aksaray Plise Perde: Merkez ve Güzelyurt\'a Ölçüye Özel Kargo',
        'Amasya Plise Perde: Merzifon ve Suluova\'ya Kargo' => 'Amasya Plise Perde: Merzifon\'da ve Suluova\'da Kargoyla',
        'Artvin Plise Perde: Hopa ve Arhavi\'ye Kargo ile Teslim' => 'Artvin Plise Perde: Hopa ve Arhavi\'ye 3-7 Günde Kargo',
        'Balıkesir Plise Perde: Ayvalık ve Edremit\'e Kargo' => 'Balıkesir Plise Perde: Ayvalık, Edremit ve Bandırma\'ya Kargo',
        'Bartın Plise Perde: Amasra ve Ulus\'a Kargoyla Teslim' => 'Bartın Plise Perde: Amasra ve Ulus İçin Kargoyla Teslimat',
        'Batman Plise Perde: Hasankeyf ve Kozluk\'a Kargo' => 'Batman Plise Perde: Hasankeyf ve Kozluk\'a Kapıya Kadar Kargo',
        'Bayburt Plise Perde: Aydıntepe ve Demirözü\'ne Kargo' => 'Bayburt Plise Perde: Aydıntepe ve Demirözü Adreslerine Kargo',
        'Bilecik Plise Perde: Bozüyük ve Söğüt\'e Kargoyla Teslim' => 'Bilecik Plise Perde: Bozüyük\'ten Osmaneli\'ye Gönderim',
        'Bingöl Plise Perde: Genç ve Solhan\'a Kargo ile Gönderim' => 'Bingöl Plise Perde: Genç ve Solhan\'a Kurulum Setiyle Teslim',
        'Bitlis Plise Perde: Tatvan ve Ahlat\'a Kargoyla' => 'Bitlis Plise Perde: Tatvan\'da ve Ahlat\'ta Kapıda Teslim',
        'Burdur Plise Perde: Bucak ve Gölhisar\'a Kargo' => 'Burdur Plise Perde: Bucak ve Gölhisar\'a Ölçüye Özel Teslim',
        'Bursa Plise Perde: Nilüfer ve Mudanya\'ya Kargoyla Teslim' => 'Bursa Plise Perde: Nilüfer, Mudanya ve İnegöl\'e Gönderim',
        'Çanakkale Plise Perde: Gelibolu ve Biga\'ya Kargo' => 'Çanakkale Plise Perde: Gelibolu ve Biga\'ya Kargoyla Gönderim',
        'Çankırı Plise Perde: Ilgaz ve Çerkeş\'e Kargoyla' => 'Çankırı Plise Perde: Ilgaz ve Çerkeş\'e Kargo',
        'Çorum Plise Perde: Sungurlu ve Osmancık\'a Kargo' => 'Çorum Plise Perde: Sungurlu\'dan Osmancık\'a Kapıda Teslim',
        'Denizli Plise Perde: Pamukkale ve Merkezefendi\'ye Kargo' => 'Denizli Plise Perde: Pamukkale ve Merkezefendi Dâhil Kargo',
        'Diyarbakır Plise Perde: Kayapınar ve Bismil\'e Kargoyla' => 'Diyarbakır Plise Perde: Kayapınar, Bismil ve Silvan\'a Kargo',
        'Edirne Plise Perde: Keşan ve Uzunköprü\'ye Kargo' => 'Edirne Plise Perde: Keşan, Uzunköprü ve Enez\'e Gönderim',
        'Elazığ Plise Perde: Harput ve Keban\'a Kargoyla Teslim' => 'Elazığ Plise Perde: Harput ve Keban\'a 3-7 Günde Kargo',
        'Erzincan Plise Perde: Kemaliye ve Refahiye\'ye Kargo' => 'Erzincan Plise Perde: Kemaliye ve Refahiye\'deki Evlere Kargo',
        'Erzurum Plise Perde: Palandöken ve Aziziye\'ye Kargoyla' => 'Erzurum Plise Perde: Palandöken ve Aziziye\'ye Teslimat',
        'Eskişehir Plise Perde: Odunpazarı ve Tepebaşı\'na Kargo' => 'Eskişehir Plise Perde: Odunpazarı ve Tepebaşı\'na Teslimat',
        'Gaziantep Plise Perde: Şahinbey ve Şehitkâmil\'e Kargo' => 'Gaziantep Plise Perde: Nizip ve Şahinbey Adreslerine Kargo',
        'Giresun Plise Perde: Tirebolu ve Görele\'ye Kargoyla' => 'Giresun Plise Perde: Tirebolu ve Görele İçin Teslimat',
        'Gümüşhane Plise Perde: Torul ve Kelkit\'e Kargo' => 'Gümüşhane Plise Perde: Torul ve Kelkit\'e Ölçüye Özel Teslim',
        'Hatay Plise Perde: İskenderun ve Samandağ\'a Kargoyla' => 'Hatay Plise Perde: İskenderun\'dan Samandağ\'a Kargo',
        'Isparta Plise Perde: Eğirdir ve Yalvaç\'a Kargoyla Teslim' => 'Isparta Plise Perde: Eğirdir\'de ve Yalvaç\'ta Kapıda Teslim',
        'Büyükçekmece Plise Perde: Mimarsinan ve Kumburgaz\'da Keşif' => 'Büyükçekmece Plise Perde: Kumburgaz\'dan Mimaroba\'ya Keşif',
        'Esenler Plise Perde: Davutpaşa ve Oruçreis\'te Ücretsiz Keşif' => 'Esenler Plise Perde: Davutpaşa ve Oruçreis\'te Evde Ölçü',
        'Eyüpsultan Plise Perde: Göktürk ve Kemerburgaz\'da Keşif' => 'Eyüpsultan Plise Perde: Alibeyköy\'den Göktürk\'e Keşif',
        'Fatih Plise Perde: Balat ve Samatya\'da Yerinde Ölçü' => 'Fatih Plise Perde: Balat\'ta ve Samatya\'da Yerinde Ölçü',
        'Gaziosmanpaşa Plise Perde: Yıldıztabya ve Sarıgöl\'de Ölçü' => 'Gaziosmanpaşa Plise Perde: Sarıgöl\'den Yıldıztabya\'ya Ölçü',
        'Kâğıthane Plise Perde: Seyrantepe ve Çağlayan\'da Keşif' => 'Kâğıthane Plise Perde: Çağlayan ve Nurtepe\'de Evde Ölçü',
        'Silivri Plise Perde: Selimpaşa ve Gümüşyaka\'da Keşif' => 'Silivri Plise Perde: Selimpaşa ve Gümüşyaka\'ya Ekip Ziyareti',
        'Sultangazi Plise Perde: Gazi ve Habibler\'de Yerinde Ölçü' => 'Sultangazi Plise Perde: Gazi ve Habibler\'de Ücretsiz Montaj',
        'Zeytinburnu Plise Perde: Kazlıçeşme ve Telsiz\'de Ölçü' => 'Zeytinburnu Plise Perde: Kazlıçeşme ve Telsiz\'de Evde Ölçü',
        'Kahramanmaraş Plise Perde: Elbistan ve Onikişubat\'a Kargo' => 'Kahramanmaraş Plise Perde: Elbistan ve Onikişubat İçin Kargo',
        'Karabük Plise Perde: Safranbolu ve Eskipazar\'a Kargo' => 'Karabük Plise Perde: Safranbolu\'da ve Yenice\'de Kargoyla',
        'Karaman Plise Perde: Ermenek ve Sarıveliler\'e Kargo' => 'Karaman Plise Perde: Ermenek\'e ve Sarıveliler\'e Kargo',
        'Kars Plise Perde: Sarıkamış ve Kağızman\'a Kargoyla' => 'Kars Plise Perde: Sarıkamış ve Kağızman\'daki Evlere Kargo',
        'Kastamonu Plise Perde: Taşköprü ve İnebolu\'ya Kargo' => 'Kastamonu Plise Perde: Taşköprü\'den İnebolu\'ya Kapıda Teslim',
        'Kırıkkale Plise Perde: Yahşihan ve Merkeze Kargo' => 'Kırıkkale Plise Perde: Merkez ve Yahşihan\'a Kargo',
        'Kırklareli Plise Perde: Lüleburgaz ve Vize\'ye Kargo' => 'Kırklareli Plise Perde: Lüleburgaz ve Vize\'ye Kargoyla',
        'Kırşehir Plise Perde: Mucur ve Kaman\'a Kargoyla' => 'Kırşehir Plise Perde: Mucur ve Kaman\'a Kapıya Kadar Kargo',
        'Kilis Plise Perde: Musabeyli ve Elbeyli\'ye Kargo' => 'Kilis Plise Perde: Musabeyli ve Elbeyli İçin Teslimat',
        'Dilovası Plise Perde: Tavşancıl ve Diliskelesi\'nde Ölçü' => 'Dilovası Plise Perde: Tavşancıl ve Çerkeşli\'ye Ekip Ziyareti',
        'Kandıra Plise Perde: Kerpe ve Kefken\'de Yerinde Ölçü' => 'Kandıra Plise Perde: Kerpe\'de ve Kefken\'de Yerinde Ölçü',
        'Kütahya Plise Perde: Tavşanlı ve Simav\'a Kargoyla' => 'Kütahya Plise Perde: Tavşanlı ve Simav\'a Ölçüye Özel Teslim',
        'Manisa Plise Perde: Akhisar ve Salihli\'ye Kargo' => 'Manisa Plise Perde: Akhisar\'dan Salihli\'ye Kargo',
        'Muş Plise Perde: Bulanık ve Malazgirt\'e Kargo' => 'Muş Plise Perde: Bulanık ve Malazgirt Adreslerine Kargo',
        'Nevşehir Plise Perde: Göreme ve Ürgüp\'e Kargoyla' => 'Nevşehir Plise Perde: Göreme ve Ürgüp\'teki Otellere Kargo',
        'Niğde Plise Perde: Ulukışla ve Merkeze Kargo ile Teslim' => 'Niğde Plise Perde: Merkez ve Ulukışla\'ya Ölçüye Özel Kargo',
        'Ordu Plise Perde: Ünye ve Fatsa\'ya Kargoyla Teslim' => 'Ordu Plise Perde: Ünye ve Fatsa\'ya Kurulum Setiyle Teslim',
        'Osmaniye Plise Perde: Kadirli ve Düziçi\'ne Kargo' => 'Osmaniye Plise Perde: Kadirli\'ye ve Düziçi\'ne Kargo',
        'Rize Plise Perde: Çayeli ve Ardeşen\'e Kargoyla' => 'Rize Plise Perde: Çayeli ve Ardeşen\'e Kargoyla Gönderim',
        'Adapazarı Plise Perde: Tığcılar ve Yağcılar\'da Yerinde Ölçü' => 'Adapazarı Plise Perde: Tığcılar ve Yağcılar\'da Montaj',
        'Sapanca Plise Perde: Mahmudiye ve Kırkpınar\'da Keşif' => 'Sapanca Plise Perde: Mahmudiye ve Kırkpınar\'a Ekip Ziyareti',
        'Serdivan Plise Perde: Arabacıalanı ve Kemalpaşa\'da Ölçü' => 'Serdivan Plise Perde: Kemalpaşa\'dan Arabacıalanı\'na Ölçü',
        'Samsun Plise Perde: Atakum ve Bafra\'ya Kargo' => 'Samsun Plise Perde: Atakum\'dan Bafra\'ya Kargo ile Teslim',
        'Siirt Plise Perde: Kurtalan ve Pervari\'ye Kargo' => 'Siirt Plise Perde: Kurtalan ve Pervari İçin Kargo',
        'Sinop Plise Perde: Gerze ve Ayancık\'a Kargoyla' => 'Sinop Plise Perde: Gerze ve Ayancık\'a Kurulum Setiyle Teslim',
        'Sivas Plise Perde: Şarkışla ve Zara\'ya Kargo' => 'Sivas Plise Perde: Şarkışla ve Zara\'ya Ölçü Rehberiyle Kargo',
        'Şırnak Plise Perde: Cizre ve Silopi\'ye Kargoyla Teslim' => 'Şırnak Plise Perde: Cizre\'den Silopi\'ye Kargo ile Teslim',
        'Tekirdağ Plise Perde: Çorlu ve Çerkezköy\'e Kargo' => 'Tekirdağ Plise Perde: Çorlu ve Çerkezköy İçin Kargo',
        'Tokat Plise Perde: Niksar ve Erbaa\'ya Kargoyla' => 'Tokat Plise Perde: Niksar\'da ve Erbaa\'da Kapıda Teslim',
        'Trabzon Plise Perde: Akçaabat ve Yomra\'ya Kargo' => 'Trabzon Plise Perde: Akçaabat\'tan Yomra\'ya Kargo ile Teslim',
        'Tunceli Plise Perde: Pülümür ve Ovacık\'a Kargoyla' => 'Tunceli Plise Perde: Pülümür ve Ovacık Dâhil Kargo',
        'Uşak Plise Perde: Banaz ve Eşme\'ye Kargo' => 'Uşak Plise Perde: Banaz ve Eşme\'ye Ölçü Rehberiyle Kargo',
        'Van Plise Perde: Tuşba ve Erciş\'e Kargoyla Teslim' => 'Van Plise Perde: Tuşba, Erciş ve Edremit\'e Teslimat',
        'Altınova Plise Perde: Evden Ölçü, Adrese Kargo' => 'Altınova Plise Perde: Rehberle Ölçü, Kargoyla Teslim',
        'Yozgat Plise Perde: Sorgun ve Yerköy\'e Kargo' => 'Yozgat Plise Perde: Sorgun ve Yerköy\'e Kargoyla',
        'Zonguldak Plise Perde: Ereğli ve Çaycuma\'ya Kargo' => 'Zonguldak Plise Perde: Ereğli ve Çaycuma\'ya Kargoyla',
    ];

    public function up(): void
    {
        foreach (self::TITLES as $before => $after) {
            DB::table('seo_metadata')->where('locale', 'tr')->where('meta_title', $before)->update(['meta_title' => $after, 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: an old title is not written back. */
    public function down(): void {}
};
