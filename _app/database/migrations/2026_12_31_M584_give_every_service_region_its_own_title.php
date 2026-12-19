<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every service region title says one thing no other region says (user decision 18.12.2026, SEO-05d): the place and the words after
 * the colon are unique across the region pages, each title stays within 60 characters, the local sign comes from the page's own text,
 * the regions the team visits vary the wording of measuring and fitting, and the parcel regions name their climate or houses instead
 * of repeating the delivery. Only a title that still reads as before is changed, so an editor's later wording is kept.
 */
return new class extends Migration
{
    /** @var array<string, string> */
    private const array TITLES = [
        'Adana Plise Perde: Ölçüye Özel Kargo' => 'Adana Plise Perde: Çukurova Güneşine ve Batı Cepheye',
        'Adıyaman Plise Perde: Ölçüye Göre Üretim' => 'Adıyaman Plise Perde: Kurak Yaz ve İnce Toza Uygun Doku',
        'Ankara Plise Perde: Ölçüye Özel Kargo' => 'Ankara Plise Perde: Step İklimine ve Site Camlarına',
        'Bolu Plise Perde: Ücretsiz Keşif ve Montaj' => 'Bolu Plise Perde: Abant\'tan Mudurnu\'ya Ücretsiz Ölçü, Montaj',
        'Düzce Plise Perde: Ücretsiz Keşif, Yerinde Ölçü' => 'Düzce Plise Perde: Yenilenen Konutlara Ücretsiz Ölçü, Montaj',
        'Edirne Plise Perde: Ölçüye Özel, Kargoyla Kapıda' => 'Edirne Plise Perde: Trakya Rüzgârına Petek Yapılı Kumaş',
        'Elazığ Plise Perde: Ölçüye Özel, Kargoyla Teslim' => 'Elazığ Plise Perde: Taş Evden Siteye, Kurak Yaz ve Kar',
        'Erzincan Plise Perde: Ölçüye Özel Kargo' => 'Erzincan Plise Perde: Ova Rüzgârına Uygun Petek Doku',
        'Erzurum Plise Perde: Sert Kışa Uygun, Kargoyla' => 'Erzurum Plise Perde: Yüksek Rakımın Uzun Kışına Göre',
        'Eskişehir Plise Perde: Ölçüye Özel, Kargoyla' => 'Eskişehir Plise Perde: Öğrenci Dairesinden Ahşap Eve',
        'Gaziantep Plise Perde: Sıcağa Uygun, Kargoyla' => 'Gaziantep Plise Perde: Taş Evlere ve Kuru Sıcağa Uygun',
        'Giresun Plise Perde: Nemli İklime Uygun, Kargoyla' => 'Giresun Plise Perde: Yağışlı Kıyıya Silinebilir Kumaş',
        'Gümüşhane Plise Perde: Ölçüye Özel, Kargoyla' => 'Gümüşhane Plise Perde: Harşit Vadisinin Az Işığına Göre',
        'Hakkari Plise Perde: Ölçüye Özel, Kargoyla' => 'Hakkari Plise Perde: Erken Kışa ve Keskin Güneşe Karşı',
        'Hatay Plise Perde: Nemli Sıcağa Uygun, Kargoyla' => 'Hatay Plise Perde: Nemli Akdeniz Sıcağına Silinebilir Doku',
        'Iğdır Plise Perde: Kuru Sıcağa Uygun, Kargoyla' => 'Iğdır Plise Perde: Aras Ovası Sıcağına ve Ağrı Manzarasına',
        'Isparta Plise Perde: Ölçüye Özel, Kargoyla' => 'Isparta Plise Perde: Gül Bahçesi ile Göl Arasında Seçim',
        'Anadolu Yakası Plise Perde: Keşif ve Ölçü' => 'Anadolu Yakası Plise Perde: Ücretsiz Montaj ve Ölçü',
        'Adalar Plise Perde: Köşk ve Yazlıklar İçin' => 'Adalar Plise Perde: Ahşap Köşklere Adada Ücretsiz Ölçü',
        'Ataşehir Plise Perde: Rezidans ve Site Daireleri' => 'Ataşehir Plise Perde: Cam Cepheli Rezidansa Yerinde Ölçü',
        'Beykoz Plise Perde: Boğaz ve Orman Evleri' => 'Beykoz Plise Perde: Yalıdan Polonezköy\'e Ölçü ve Montaj',
        'Çekmeköy Plise Perde: Site Daireleri İçin' => 'Çekmeköy Plise Perde: Alemdağ Sitelerine Evde Ücretsiz Ölçü',
        'Kadıköy Plise Perde: Moda\'dan Fikirtepe\'ye' => 'Kadıköy Plise Perde: Moda\'dan Fikirtepe\'ye Ücretsiz Ölçü',
        'Kartal Plise Perde: Sahil ve Yamaç Evleri' => 'Kartal Plise Perde: Adalar Manzaralı Evlere Ücretsiz Keşif',
        'Maltepe Plise Perde: Sahilden Başıbüyük\'e' => 'Maltepe Plise Perde: Sahilden Başıbüyük\'e Adreste Ölçü',
        'Pendik Plise Perde: Kıyıdan Kurtköy\'e' => 'Pendik Plise Perde: Kıyıdan Kurtköy\'e Ölçü ve Montaj',
        'Sancaktepe Plise Perde: Samandıra, Sarıgazi' => 'Sancaktepe Plise Perde: Samandıra ve Sarıgazi\'ye Keşif',
        'Sultanbeyli Plise Perde: Mahremiyet ve Işık' => 'Sultanbeyli Plise Perde: Mahremiyete Göre Yerinde Ölçü',
        'Şile Plise Perde: Yazlık ve Sahil Evleri' => 'Şile Plise Perde: Ağva ve Sahil Yazlıklarına Ücretsiz Keşif',
        'Tuzla Plise Perde: Ücretsiz Keşif ve Ölçü' => 'Tuzla Plise Perde: Sahil Nemine Uygun Kumaş, Ücretsiz Ölçü',
        'Ümraniye Plise Perde: Yerinde Ölçü ve Montaj' => 'Ümraniye Plise Perde: Site ve Çamlıca Evlerine Keşif',
        'Üsküdar Plise Perde: Boğaz Evlerine Ölçü' => 'Üsküdar Plise Perde: Boğaz\'dan Altunizade\'ye Ölçü ve Montaj',
        'Arnavutköy Plise Perde: Ücretsiz Keşif' => 'Arnavutköy Plise Perde: Yeni Site ve Müstakil Eve Keşif',
        'Avcılar Plise Perde: Marmara İçin Ölçü' => 'Avcılar Plise Perde: Marmara Kıyısındaki Sitelere Ölçü',
        'Bağcılar Plise Perde: Yerinde Ölçü, Montaj' => 'Bağcılar Plise Perde: Güneşli ve Kirazlı\'da Yerinde Ölçü',
        'Bahçelievler Plise Perde: Keşif ve Montaj' => 'Bahçelievler Plise Perde: Şirinevler\'den Yenibosna\'ya Keşif',
        'Bakırköy Plise Perde: Ücretsiz Ölçü, Montaj' => 'Bakırköy Plise Perde: Ataköy ve Florya\'ya Ücretsiz Montaj',
        'Başakşehir Plise Perde: Site Dairesine Ölçü' => 'Başakşehir Plise Perde: Bahçeşehir Sitelerine Toplu Randevu',
        'Bayrampaşa Plise Perde: Yerinde Ölçü' => 'Bayrampaşa Plise Perde: Eski Binalara Hassas Yerinde Ölçü',
        'Beşiktaş Plise Perde: Boğaz Evlerine Ölçü' => 'Beşiktaş Plise Perde: Bebek\'ten Levent\'e Adreste Ölçü',
        'Beylikdüzü Plise Perde: Site Dairesine Keşif' => 'Beylikdüzü Plise Perde: Blok Bazında Toplu Keşif',
        'Beyoğlu Plise Perde: Tarihî Binalara Ölçü' => 'Beyoğlu Plise Perde: Galata ve Cihangir Binalarına Ölçü',
        'Büyükçekmece Plise Perde: Göl ve Deniz Evleri' => 'Büyükçekmece Plise Perde: Göl ve Deniz Evlerine Keşif',
        'Çatalca Plise Perde: Müstakil Evlere Ölçü' => 'Çatalca Plise Perde: Köy ve Müstakil Evlere Ekip Ziyareti',
        'Esenler Plise Perde: Yoğun Apartmanlara Ölçü' => 'Esenler Plise Perde: Yoğun Apartmanlara Ücretsiz Keşif',
        'Esenyurt Plise Perde: Site ve Blok Keşfi' => 'Esenyurt Plise Perde: Yüksek Bloklara Bina Bazlı Keşif',
        'Eyüpsultan Plise Perde: Orman ve Haliç Evleri' => 'Eyüpsultan Plise Perde: Göktürk ve Kemerburgaz\'a Keşif',
        'Fatih Plise Perde: Tarihî Yarımada Evleri' => 'Fatih Plise Perde: Balat ve Samatya Evlerine Yerinde Ölçü',
        'Gaziosmanpaşa Plise Perde: Yamaç Evleri' => 'Gaziosmanpaşa Plise Perde: Eğimli Sokaklara Ücretsiz Ölçü',
        'Güngören Plise Perde: Merter ve Çevresi' => 'Güngören Plise Perde: Merter\'de Toza Uygun Kumaş ve Ölçü',
        'Küçükçekmece Plise Perde: Göl ve Marmara' => 'Küçükçekmece Plise Perde: Halkalı\'dan Atakent\'e Montaj',
        'Kâğıthane Plise Perde: Vadi ve Rezidans' => 'Kâğıthane Plise Perde: Vadi Yamacı ve Rezidansa Keşif',
        'Sarıyer Plise Perde: Orman ve Boğaz Evleri' => 'Sarıyer Plise Perde: Tarabya\'dan Kilyos\'a Ölçü ve Montaj',
        'Silivri Plise Perde: Sahil ve Yazlık Evler' => 'Silivri Plise Perde: Selimpaşa Yazlıklarına Ücretsiz Keşif',
        'Sultangazi Plise Perde: Ücretsiz Keşif ve Yerinde Ölçü' => 'Sultangazi Plise Perde: Poyraz Alan Cephelere Yerinde Ölçü',
        'Şişli Plise Perde: Yerinde Ölçü ve Montaj' => 'Şişli Plise Perde: Nişantaşı\'ndan Mecidiyeköy\'e Ölçü',
        'Zeytinburnu Plise Perde: Yerinde Ölçü ve Keşif' => 'Zeytinburnu Plise Perde: Lodosa ve Neme Karşı Adreste Ölçü',
        'İzmir Plise Perde: Ölçü Rehberi ve Kargo' => 'İzmir Plise Perde: Ege Güneşi ve İmbata Uygun Sistem',
        'Kahramanmaraş Plise Perde: Ölçü ve Kargo' => 'Kahramanmaraş Plise Perde: Yeni Konut Bloklarına Doku',
        'Karabük Plise Perde: Ölçü Rehberi ve Kargo' => 'Karabük Plise Perde: Safranbolu Konaklarına Delmeden',
        'Karaman Plise Perde: Ölçü Rehberi ve Kargo' => 'Karaman Plise Perde: Bol Güneşe ve Kurak Rüzgâra Göre',
        'Kars Plise Perde: Ölçü Rehberi ve Kargo' => 'Kars Plise Perde: Taş Duvara Kasa İçi Petek Kurulum',
        'Kastamonu Plise Perde: Ölçü Rehberi ve Kargo' => 'Kastamonu Plise Perde: Kıyı Nemi ile İç Kesim Ayazına',
        'Kayseri Plise Perde: Ölçü Rehberi ve Kargo' => 'Kayseri Plise Perde: Erciyes Ayazına ve Talas Taş Evlerine',
        'Kırıkkale Plise Perde: Ölçü ve Kargo Rehberi' => 'Kırıkkale Plise Perde: Lojman Camına ve Sanayi Tozuna',
        'Kırklareli Plise Perde: Ölçü Rehberi ve Kargo' => 'Kırklareli Plise Perde: Poyraza ve Bağ Evlerine Uygun',
        'Kırşehir Plise Perde: Ölçü Rehberi ve Kargo' => 'Kırşehir Plise Perde: Güçlü Yaz Güneşine ve Kuru Havaya',
        'Kilis Plise Perde: Ölçü Rehberi ve Kargo' => 'Kilis Plise Perde: Kalın Taş Duvar ve Küçük Cam İçin',
        'Kocaeli Plise Perde: Ücretsiz Keşif ve Montaj' => 'Kocaeli Plise Perde: Ücretsiz Ölçülendirme ve Montaj',
        'Başiskele Plise Perde: Keşif, Ölçü ve Kurulum' => 'Başiskele Plise Perde: Körfez Manzaralı Sitelere Keşif',
        'Çayırova Plise Perde: Keşif, Ölçü ve Kurulum' => 'Çayırova Plise Perde: Gündüz Uyuyanlara Karartma ve Ölçü',
        'Darıca Plise Perde: Yerinde Ölçü ve Ücretsiz Keşif' => 'Darıca Plise Perde: Deniz Cephesine Tuza Uygun Ölçü',
        'Derince Plise Perde: Ücretsiz Keşif ve Montaj' => 'Derince Plise Perde: Liman Komşusu Evlere Ücretsiz Keşif',
        'Dilovası Plise Perde: Yerinde Ölçü ve Montaj' => 'Dilovası Plise Perde: Toza Silinebilir Kumaş, Yerinde Ölçü',
        'Gebze Plise Perde: Keşif, Ölçü ve Montaj' => 'Gebze Plise Perde: Aynı Ekip Ölçer, 2-4 Günde Takar',
        'Gölcük Plise Perde: Yerinde Ölçü ve Kurulum' => 'Gölcük Plise Perde: Lojman ve Yazlıklara Taşınabilir Sistem',
        'İzmit Plise Perde: Keşif, Ölçü ve Montaj' => 'İzmit Plise Perde: Ücretsiz Ölçü, 2-4 İş Gününde Montaj',
        'Kandıra Plise Perde: Keşif, Ölçü ve Kurulum' => 'Kandıra Plise Perde: Orman Köylerine Ekip Gelir, Ölçer',
        'Karamürsel Plise Perde: Keşif, Ölçü ve Montaj' => 'Karamürsel Plise Perde: Sahil ve Yamaç Evlerine Montaj',
        'Kartepe Plise Perde: Keşif, Ölçü ve Montaj' => 'Kartepe Plise Perde: Karlı Dağ Evlerine Adreste Ölçü',
        'Körfez Plise Perde: Keşif, Ölçü ve Montaj' => 'Körfez Plise Perde: Kıyı Nemi ve Sanayi Tozuna Göre Montaj',
        'Konya Plise Perde: Ölçüye Özel, Kargoyla Gelir' => 'Konya Plise Perde: Bozkır Güneşine Göre Kumaş, Kargoyla',
        'Kütahya Plise Perde: Ölçüye Özel, Kargoyla Teslim' => 'Kütahya Plise Perde: Cam Kenarı Yoğuşmasına Karşı',
        'Malatya Plise Perde: Ölçüye Özel, Kargoyla Teslim' => 'Malatya Plise Perde: Kavurucu Yaz ve Ayazlı Kış İçin',
        'Manisa Plise Perde: Ölçüye Özel, Kargoyla Gelir' => 'Manisa Plise Perde: Ova Tozuna ve Batı Cepheye Uygun',
        'Mardin Plise Perde: Ölçüye Özel, Kargoyla Teslim' => 'Mardin Plise Perde: Kalın Taşın İçindeki Cama Göre',
        'Mersin Plise Perde: Ölçüye Özel, Kargoyla Gelir' => 'Mersin Plise Perde: Kıyı Nemi ve Solmaya Dayanıklı Doku',
        'Muğla Plise Perde: Ölçüye Özel, Kargoyla Teslim' => 'Muğla Plise Perde: Bodrum\'dan Fethiye\'ye Villa Camları',
        'Muş Plise Perde: Ölçüye Özel, Kargoyla Teslim' => 'Muş Plise Perde: Karlı Kış ve Açık Ova Güneşine Göre',
        'Nevşehir Plise Perde: Ölçüye Özel, Kargoyla Gelir' => 'Nevşehir Plise Perde: Tüf Kaya Evlere ve Kemerli Camlara',
        'Niğde Plise Perde: Ölçüye Özel, Kargoyla Teslim' => 'Niğde Plise Perde: Yüksek Rakım ve Sert Kışa Uygun Doku',
        'Ordu Plise Perde: Ölçüye Özel, Kargoyla Gelir' => 'Ordu Plise Perde: Sahilden Yaylaya Neme Uygun Seçim',
        'Osmaniye Plise Perde: Ölçüye Özel, Kargoyla Teslim' => 'Osmaniye Plise Perde: Sıcak ve Nemli Ova Yazına Göre',
        'Rize Plise Perde: Ölçüye Özel, Kargoyla Teslim' => 'Rize Plise Perde: Yağmurun Şehrinde Yamaç Evlerine',
        'Sakarya Plise Perde: Ücretsiz Keşif ve Montaj' => 'Sakarya Plise Perde: 16 İlçede Ücretsiz Ölçü ve Montaj',
        'Adapazarı Plise Perde: Keşif, Ölçü, Kurulum' => 'Adapazarı Plise Perde: Sıkışık Apartman Camına Yerinde Ölçü',
        'Akyazı Plise Perde: Ücretsiz Keşif, Yerinde Ölçü' => 'Akyazı Plise Perde: Ova Sisine Uygun Kumaş, Evde Ölçü',
        'Arifiye Plise Perde: Ücretsiz Keşif, Ölçü, Montaj' => 'Arifiye Plise Perde: Site, Lojman ve Kiralığa Keşif',
        'Erenler Plise Perde: Ücretsiz Keşif ve Ölçü' => 'Erenler Plise Perde: Yeni Sitelerin Geniş Camına Ölçü',
        'Ferizli Plise Perde: Ücretsiz Keşif ve Ölçü' => 'Ferizli Plise Perde: Randevudan Kuruluma Aynı Ekip',
        'Geyve Plise Perde: Ücretsiz Keşif ve Yerinde Ölçü' => 'Geyve Plise Perde: Vadi Evlerine ve Eski Çarşıya Keşif',
        'Hendek Plise Perde: Ücretsiz Keşif, Ölçü, Montaj' => 'Hendek Plise Perde: Apartmandan Bahçeli Eve Ölçü ve Montaj',
        'Karapürçek Plise Perde: Keşif, Ölçü ve Montaj' => 'Karapürçek Plise Perde: Köyden Köye Ücretsiz Keşif',
        'Karasu Plise Perde: Ücretsiz Keşif, Ölçü, Montaj' => 'Karasu Plise Perde: Tuzlu Rüzgâra Karşı Yazlığa Montaj',
        'Kaynarca Plise Perde: Ücretsiz Keşif ve Ölçü' => 'Kaynarca Plise Perde: Yağışa Uygun Kumaş, Adreste Ölçü',
        'Kocaali Plise Perde: Ücretsiz Keşif, Ölçü, Montaj' => 'Kocaali Plise Perde: Sahil Yazlıklarına Ücretsiz Montaj',
        'Pamukova Plise Perde: Keşif, Ölçü ve Montaj' => 'Pamukova Plise Perde: Eğri Duvara Milimetrik Ölçü',
        'Sapanca Plise Perde: Göl Evleri İçin Ölçüye Özel' => 'Sapanca Plise Perde: Göl Evi, Bungalov ve Villaya Keşif',
        'Serdivan Plise Perde: Site ve Daireye Özel Ölçü' => 'Serdivan Plise Perde: Kiracı Dostu Site Dairesi Ölçüsü',
        'Söğütlü Plise Perde: Yerinde Ölçü ve Montaj' => 'Söğütlü Plise Perde: Az Katlı Ova Evlerine Yerinde Ölçü',
        'Taraklı Plise Perde: Tarihî Evlere Özel Ölçü' => 'Taraklı Plise Perde: Ahşap Konakların Yamuk Kasasına Ölçü',
        'Samsun Plise Perde: Ölçüye Özel, Kargoyla Teslim' => 'Samsun Plise Perde: Kıyıdan İç Kesime, Cama Delmeden',
        'Siirt Plise Perde: Sıcağa Dayanıklı, Kargoyla Teslim' => 'Siirt Plise Perde: Sıcak Yaz, Sert Kış ve Toza Göre',
        'Sivas Plise Perde: Soğuğa Karşı Petek Yalıtım' => 'Sivas Plise Perde: Yüksek Rakımda Çift Katlı Petek Yapı',
        'Şanlıurfa Plise Perde: Güneşe Karşı Ölçüye Özel' => 'Şanlıurfa Plise Perde: Dik Yaz Güneşine ve İnce Toza Karşı',
        'Şırnak Plise Perde: Dağ ve Ova İçin Ölçüye Özel' => 'Şırnak Plise Perde: Ova Sıcağı ile Dağ Soğuğuna Ayrı Seçim',
        'Tekirdağ Plise Perde: Trakya Evlerine Ölçüye Özel' => 'Tekirdağ Plise Perde: Sahil Lodosu ve Çorlu Daireleri İçin',
        'Tunceli Plise Perde: Dağ Evlerine Ölçüye Özel' => 'Tunceli Plise Perde: Munzur Gölgesinde Taş Duvara Montaj',
        'Uşak Plise Perde: Halı Şehrine Ölçüye Özel' => 'Uşak Plise Perde: Halıyı Güneşten Koruyan Kumaşlar',
        'Van Plise Perde: Sert Kışa Uygun Petek Yalıtım' => 'Van Plise Perde: Göl Kıyısı ve Yüksek Plato Kışına',
        'Yalova Plise Perde: Yazlık ve Daire İçin Ölçüye Özel' => 'Yalova Plise Perde: Yazlık Site ve Yerleşik Daire Seçimi',
        'Altınova Plise Perde: Kıyı Evlerine Ölçüye Özel' => 'Altınova Plise Perde: Düz Arazide Geniş Cama Bol Işık',
        'Armutlu Plise Perde: Orman ve Deniz İçin Ölçü' => 'Armutlu Plise Perde: Ormanlı Yarımadada Nem ve Rüzgâr',
        'Çınarcık Plise Perde: Sahil Sitelerine Özel Ölçü' => 'Çınarcık Plise Perde: Sahil Sitelerinde Tuz ve Güneş',
        'Termal Plise Perde: Orman İçi Evlere Ölçüye Özel' => 'Termal Plise Perde: Kaplıca Kasabasında Nem ve Gölge',
        'Yozgat Plise Perde: Soğuğa Karşı Petek Yalıtım' => 'Yozgat Plise Perde: Karlı Kışa Petek Yapı, 14 İlçeye Kargo',
        'Zonguldak Plise Perde: Eğimli Kente Ölçüye Özel' => 'Zonguldak Plise Perde: Merdivenli Sokaklara, Neme ve Toza',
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
