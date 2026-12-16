<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Version history of the storefront (docs/05-storefront/page-map.md, /versiyon-gecmisi/)
|--------------------------------------------------------------------------
| One record per release, OLDEST FIRST: add a new release at the END of the list. The version number is worked out from the position
| (the first record is 1.0, the next 1.1, and so on), so nobody types a number and the footer always shows the last record's.
| A change of the look, the structure or a feature a visitor notices is a release; a text-only edit (wording, a title, an order) is not
| and gets no record. released_at: Y-m-d H:i on the shop's clock (config/regional.php); title and summary: per language;
| changes: a type of `types` and its text per language. A language that has no text for a record does not show that record.
| After a new record, or when a change needs none, run `php artisan version:check --stamp`; `version:check` (and its test) warns when views, styles or routes changed without it.
| A change about a page links it, named with the page's own title: `'link' => ['page' => 'turkish-address']` (a page of the content) or `'link' => ['route' => 'cart', 'title' => 'store.cart.title']` (a page of the shop's routes, `'route' => 'home'` the home page).
| Write only what a visitor notices. Never name a file, a setting, a server, a package or a security detail (no disclosure).
*/

return [
    // The fingerprint of views, styles and routes at the last release; `php artisan version:check --stamp` writes it (after a new record, or when no record is needed).
    'structure_hash' => 'f02d02fbb19a3a53',

    'types' => ['new', 'improvement', 'fix', 'content'],

    'releases' => [
        [
            'released_at' => '2026-11-27 10:00',
            'title' => [
                'tr' => 'İlk Yayın',
                'en' => 'First Release',
                'de' => 'Erste Veröffentlichung',
                'fr' => 'Première version',
                'nl' => 'Eerste release',
            ],
            'summary' => [
                'tr' => 'Mağaza açıldı. Ölçünüzü girer, fiyatı anında görür, siparişinizi tamamlarsınız.',
                'en' => 'The shop is open. Enter your measurements, see the price at once and complete your order.',
                'de' => 'Der Shop ist geöffnet. Maße eingeben, Preis sofort sehen, Bestellung abschließen.',
                'fr' => 'La boutique est ouverte. Saisissez vos mesures, voyez le prix tout de suite et validez la commande.',
                'nl' => 'De winkel is open. Vul uw maten in, zie direct de prijs en rond uw bestelling af.',
            ],
            'changes' => [
                ['type' => 'new', 'text' => [
                    'tr' => 'Plise perde ölçünüze göre sipariş edilir; fiyat ölçüyle birlikte hesaplanır.',
                    'en' => 'Pleated blinds are ordered to your size, and the price is worked out with the measurements.',
                    'de' => 'Plissees werden nach Ihrem Maß bestellt; der Preis wird mit den Maßen berechnet.',
                    'fr' => 'Les stores plissés se commandent sur mesure ; le prix se calcule avec les dimensions.',
                    'nl' => 'Plisségordijnen bestelt u op maat; de prijs wordt met de maten berekend.',
                ]],
                ['type' => 'new', 'text' => [
                    'tr' => 'Ürünler kategorilere ayrılır; renk ve kumaş seçenekleri her ürün sayfasında görünür.',
                    'en' => 'Products are grouped in categories; colour and fabric options appear on every product page.',
                    'de' => 'Produkte sind nach Kategorien geordnet; Farb- und Stoffoptionen stehen auf jeder Produktseite.',
                    'fr' => 'Les produits sont classés par catégorie ; couleurs et tissus figurent sur chaque fiche produit.',
                    'nl' => 'Producten staan in categorieën; kleur- en stofopties staan op elke productpagina.',
                ]],
                ['type' => 'new', 'text' => [
                    'tr' => 'Sepet ve ödeme adımları açıldı.',
                    'en' => 'The cart and checkout steps are open.',
                    'de' => 'Warenkorb und Kasse sind geöffnet.',
                    'fr' => 'Le panier et les étapes de paiement sont ouverts.',
                    'nl' => 'Winkelwagen en afrekenen zijn geopend.',
                ], 'link' => ['route' => 'cart', 'title' => 'store.cart.title']],
            ],
        ],
        [
            'released_at' => '2026-11-30 10:00',
            'title' => [
                'tr' => 'Ölçü ve Sepet',
                'en' => 'Measuring and Cart',
                'de' => 'Maß und Warenkorb',
                'fr' => 'Mesures et panier',
                'nl' => 'Maten en winkelwagen',
            ],
            'summary' => [
                'tr' => 'Ölçü sihirbazı yönlendirir, sepet seçimlerinizi eksiksiz gösterir.',
                'en' => 'The measuring guide leads you, and the cart shows every choice you made.',
                'de' => 'Der Maßassistent führt Sie, der Warenkorb zeigt jede Auswahl.',
                'fr' => 'L\'assistant de mesure vous guide, le panier affiche chacun de vos choix.',
                'nl' => 'De maatwizard leidt u, de winkelwagen toont elke keuze.',
            ],
            'changes' => [
                ['type' => 'new', 'text' => [
                    'tr' => 'Sihirbazda her seçenek için açıklama ve görsel yer alır.',
                    'en' => 'Each option in the guide has an explanation and a picture.',
                    'de' => 'Im Assistenten hat jede Option eine Erklärung und ein Bild.',
                    'fr' => 'Chaque option de l\'assistant comporte une explication et une image.',
                    'nl' => 'Elke optie in de wizard heeft uitleg en een afbeelding.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Sepet ve ödeme özetinde ürün görseli ve tüm seçimler görünür.',
                    'en' => 'The cart and order summary show the product picture and all choices.',
                    'de' => 'Warenkorb und Bestellübersicht zeigen Produktbild und alle Auswahlen.',
                    'fr' => 'Le panier et le récapitulatif montrent l\'image du produit et tous les choix.',
                    'nl' => 'Winkelwagen en overzicht tonen de productafbeelding en alle keuzes.',
                ]],
                ['type' => 'new', 'text' => [
                    'tr' => 'Sepetten çıkardığınız ürünü "Geri Al" ile döndürebilirsiniz.',
                    'en' => 'A product removed from the cart can be restored with "Undo".',
                    'de' => 'Ein entfernter Artikel lässt sich mit „Rückgängig“ zurückholen.',
                    'fr' => 'Un produit retiré du panier se récupère avec « Annuler ».',
                    'nl' => 'Een verwijderd product haalt u terug met "Ongedaan maken".',
                ], 'link' => ['route' => 'cart', 'title' => 'store.cart.title']],
            ],
        ],
        [
            'released_at' => '2026-12-04 10:00',
            'title' => [
                'tr' => 'Vitrin Yenilendi',
                'en' => 'Refreshed Storefront',
                'de' => 'Neu gestaltete Startseite',
                'fr' => 'Vitrine rénovée',
                'nl' => 'Vernieuwde winkel',
            ],
            'summary' => [
                'tr' => 'Katalog, içerik ve yorum sayfaları yeniden düzenlendi.',
                'en' => 'Catalogue, content and review pages were reorganised.',
                'de' => 'Katalog-, Inhalts- und Bewertungsseiten wurden neu geordnet.',
                'fr' => 'Les pages catalogue, contenu et avis ont été réorganisées.',
                'nl' => 'Catalogus-, inhoud- en beoordelingspagina\'s zijn opnieuw ingedeeld.',
            ],
            'changes' => [
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Kategori sayfalarında "Daha Fazla Göster" ile liste adım adım açılır.',
                    'en' => 'Category pages open the list step by step with "Show more".',
                    'de' => 'Kategorieseiten erweitern die Liste schrittweise mit „Mehr anzeigen“.',
                    'fr' => 'Les pages de catégorie déroulent la liste pas à pas avec « Afficher plus ».',
                    'nl' => 'Categoriepagina\'s openen de lijst stap voor stap met "Meer tonen".',
                ]],
                ['type' => 'new', 'text' => [
                    'tr' => 'Yazı ve yazar listeleri kart görünümüyle sunulur.',
                    'en' => 'Articles and author lists come as cards.',
                    'de' => 'Artikel- und Autorenlisten erscheinen als Karten.',
                    'fr' => 'Les listes d\'articles et d\'auteurs s\'affichent en cartes.',
                    'nl' => 'Artikel- en auteurslijsten verschijnen als kaarten.',
                ], 'link' => ['route' => 'blog', 'title' => 'store.blog.title']],
                ['type' => 'new', 'text' => [
                    'tr' => 'Yorumlardaki fotoğraflar büyütülüp incelenebilir.',
                    'en' => 'Photos in reviews can be enlarged and examined.',
                    'de' => 'Fotos in Bewertungen lassen sich vergrößern.',
                    'fr' => 'Les photos des avis peuvent être agrandies.',
                    'nl' => 'Foto\'s in beoordelingen kunt u vergroten.',
                ], 'link' => ['route' => 'store.reviews', 'title' => 'product_reviews.page.title']],
            ],
        ],
        [
            'released_at' => '2026-12-05 10:00',
            'title' => [
                'tr' => 'Yeni Tasarım',
                'en' => 'New Design',
                'de' => 'Neues Design',
                'fr' => 'Nouveau design',
                'nl' => 'Nieuw ontwerp',
            ],
            'summary' => [
                'tr' => 'Tüm site tek tasarım diliyle yeniden çizildi; daha net, daha hızlı, dar ekranlara uygun.',
                'en' => 'The whole site was redrawn in one design language: clearer, faster, suited to narrow screens.',
                'de' => 'Die ganze Seite wurde in einer Designsprache neu gezeichnet: klarer, schneller, für schmale Bildschirme geeignet.',
                'fr' => 'Tout le site a été redessiné dans un seul langage visuel : plus net, plus rapide, adapté aux petits écrans.',
                'nl' => 'De hele site is in één ontwerptaal hertekend: helderder, sneller, geschikt voor smalle schermen.',
            ],
            'changes' => [
                ['type' => 'new', 'text' => [
                    'tr' => 'Ana sayfada slayt gösterisi ve yeniden düzenlenen bölümler.',
                    'en' => 'A slideshow and reorganised sections on the home page.',
                    'de' => 'Eine Diashow und neu geordnete Bereiche auf der Startseite.',
                    'fr' => 'Un diaporama et des sections réorganisées sur la page d\'accueil.',
                    'nl' => 'Een diavoorstelling en nieuw ingedeelde secties op de startpagina.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Üst çubuk, menü ve dil seçimi sadeleşti.',
                    'en' => 'The top bar, menu and language choice are simpler.',
                    'de' => 'Kopfleiste, Menü und Sprachwahl sind schlichter.',
                    'fr' => 'La barre supérieure, le menu et le choix de langue sont plus simples.',
                    'nl' => 'De bovenbalk, het menu en de taalkeuze zijn eenvoudiger.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Ürün görselleri ve sosyal medya simgeleri yenilendi.',
                    'en' => 'Product pictures and social icons were renewed.',
                    'de' => 'Produktbilder und Social-Media-Symbole wurden erneuert.',
                    'fr' => 'Les images produit et les icônes sociales ont été renouvelées.',
                    'nl' => 'Productafbeeldingen en social-pictogrammen zijn vernieuwd.',
                ]],
                ['type' => 'new', 'text' => [
                    'tr' => 'Çerez penceresinde tercihlerinizi tek tek seçebilirsiniz.',
                    'en' => 'The cookie dialog lets you choose each preference.',
                    'de' => 'Im Cookie-Fenster wählen Sie jede Einstellung einzeln.',
                    'fr' => 'La fenêtre des cookies permet de choisir chaque préférence.',
                    'nl' => 'In het cookievenster kiest u elke voorkeur apart.',
                ], 'link' => ['route' => 'cookie.preferences', 'title' => 'store.cookies.preferences']],
            ],
        ],
        [
            'released_at' => '2026-12-06 10:00',
            'title' => [
                'tr' => 'Arama ve Hesabım',
                'en' => 'Search and My Account',
                'de' => 'Suche und Mein Konto',
                'fr' => 'Recherche et mon compte',
                'nl' => 'Zoeken en Mijn account',
            ],
            'summary' => [
                'tr' => 'Aradığınızı hızla bulun; hesabınız uygulama gibi çalışır, beş dilde kullanılır.',
                'en' => 'Find what you need fast; your account works like an app and speaks five languages.',
                'de' => 'Finden Sie schnell, was Sie suchen; Ihr Konto funktioniert wie eine App in fünf Sprachen.',
                'fr' => 'Trouvez vite ce que vous cherchez ; votre compte fonctionne comme une appli en cinq langues.',
                'nl' => 'Vind snel wat u zoekt; uw account werkt als een app in vijf talen.',
            ],
            'changes' => [
                ['type' => 'new', 'text' => [
                    'tr' => 'Arama kutusu ürün, renk ve içerik sonuçlarını birlikte getirir.',
                    'en' => 'The search box returns products, colours and content together.',
                    'de' => 'Die Suche liefert Produkte, Farben und Inhalte zusammen.',
                    'fr' => 'La recherche réunit produits, couleurs et contenus.',
                    'nl' => 'Zoeken toont producten, kleuren en inhoud samen.',
                ]],
                ['type' => 'new', 'text' => [
                    'tr' => 'Hesabım sayfasında sipariş özeti ve bildirim zili bulunur.',
                    'en' => 'My Account has an order summary and a notification bell.',
                    'de' => 'Mein Konto zeigt eine Bestellübersicht und eine Benachrichtigungsglocke.',
                    'fr' => 'Mon compte propose un résumé des commandes et une cloche de notifications.',
                    'nl' => 'Mijn account heeft een besteloverzicht en een meldingsbel.',
                ]],
                ['type' => 'new', 'text' => [
                    'tr' => 'Üyelik ve giriş beş dilde kullanılır.',
                    'en' => 'Sign-up and login work in five languages.',
                    'de' => 'Registrierung und Anmeldung gibt es in fünf Sprachen.',
                    'fr' => 'L\'inscription et la connexion existent en cinq langues.',
                    'nl' => 'Registreren en inloggen werken in vijf talen.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Televizyon ve geniş ekranlarda düzen uyarlandı.',
                    'en' => 'The layout adapts to televisions and wide screens.',
                    'de' => 'Das Layout passt sich Fernsehern und breiten Bildschirmen an.',
                    'fr' => 'La mise en page s\'adapte aux téléviseurs et aux grands écrans.',
                    'nl' => 'De indeling past zich aan op tv\'s en brede schermen.',
                ]],
            ],
        ],
        [
            'released_at' => '2026-12-07 10:00',
            'title' => [
                'tr' => 'Yeni Sayfalar',
                'en' => 'New Pages',
                'de' => 'Neue Seiten',
                'fr' => 'Nouvelles pages',
                'nl' => 'Nieuwe pagina\'s',
            ],
            'summary' => [
                'tr' => 'Hizmet bölgeleri, kullanım alanları ve yasal belgeler ayrı sayfalara kavuştu.',
                'en' => 'Service regions, usage areas and legal documents now have their own pages.',
                'de' => 'Servicegebiete, Einsatzbereiche und rechtliche Dokumente haben eigene Seiten.',
                'fr' => 'Zones de service, usages et documents juridiques ont désormais leurs propres pages.',
                'nl' => 'Servicegebieden, toepassingen en juridische documenten hebben nu eigen pagina\'s.',
            ],
            'changes' => [
                ['type' => 'new', 'text' => [
                    'tr' => 'Hizmet bölgeleri il ve ilçe bazında listelenir.',
                    'en' => 'Service regions are listed by province and district.',
                    'de' => 'Servicegebiete sind nach Provinz und Bezirk aufgelistet.',
                    'fr' => 'Les zones de service sont listées par province et district.',
                    'nl' => 'Servicegebieden staan per provincie en district.',
                ], 'link' => ['page' => 'hizmet-bolgeleri']],
                ['type' => 'new', 'text' => [
                    'tr' => 'Sözleşmelerimiz ve Politikalarımız iki ayrı sayfada toplandı.',
                    'en' => 'Agreements and Policies are gathered on two separate pages.',
                    'de' => 'Verträge und Richtlinien stehen auf zwei getrennten Seiten.',
                    'fr' => 'Les contrats et les politiques sont réunis sur deux pages distinctes.',
                    'nl' => 'Overeenkomsten en beleid staan op twee aparte pagina\'s.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Yönetim paneli sayfa geçişleri hızlandı.',
                    'en' => 'Page changes in the admin panel are quicker.',
                    'de' => 'Seitenwechsel im Verwaltungsbereich sind schneller.',
                    'fr' => 'Les changements de page du panneau d\'administration sont plus rapides.',
                    'nl' => 'Paginawissels in het beheerpaneel zijn sneller.',
                ]],
            ],
        ],
        [
            'released_at' => '2026-12-08 10:00',
            'title' => [
                'tr' => 'Showroom ve Hız',
                'en' => 'Showroom and Speed',
                'de' => 'Showroom und Tempo',
                'fr' => 'Showroom et rapidité',
                'nl' => 'Showroom en snelheid',
            ],
            'summary' => [
                'tr' => 'Showroom ve Instagram sayfaları açıldı; sayfalar daha hızlı açılır.',
                'en' => 'Showroom and Instagram pages opened, and pages load faster.',
                'de' => 'Showroom- und Instagram-Seiten sind online, Seiten laden schneller.',
                'fr' => 'Les pages Showroom et Instagram sont en ligne ; les pages s\'affichent plus vite.',
                'nl' => 'Showroom- en Instagram-pagina\'s zijn live en pagina\'s laden sneller.',
            ],
            'changes' => [
                ['type' => 'new', 'text' => [
                    'tr' => 'Showroom ve Instagram sayfaları yayında.',
                    'en' => 'The Showroom and Instagram pages are live.',
                    'de' => 'Die Seiten Showroom und Instagram sind online.',
                    'fr' => 'Les pages Showroom et Instagram sont en ligne.',
                    'nl' => 'De pagina\'s Showroom en Instagram zijn live.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Sık ziyaret edilen sayfalar önceden hazırlanır, açılış süresi kısalır.',
                    'en' => 'Frequently visited pages are prepared in advance, so they open sooner.',
                    'de' => 'Oft besuchte Seiten werden vorbereitet und öffnen schneller.',
                    'fr' => 'Les pages très visitées sont préparées à l\'avance et s\'ouvrent plus vite.',
                    'nl' => 'Veelbezochte pagina\'s worden vooraf klaargezet en openen sneller.',
                ]],
                ['type' => 'new', 'text' => [
                    'tr' => 'Her sayfanın düz metin sürümü okuyucu yazılımlar için sunulur.',
                    'en' => 'Every page has a plain-text version for reading software.',
                    'de' => 'Jede Seite hat eine Nur-Text-Version für Lesesoftware.',
                    'fr' => 'Chaque page dispose d\'une version texte brut pour les logiciels de lecture.',
                    'nl' => 'Elke pagina heeft een platte-tekstversie voor leessoftware.',
                ]],
            ],
        ],
        [
            'released_at' => '2026-12-09 10:00',
            'title' => [
                'tr' => 'Bağlantılı İçerik',
                'en' => 'Linked Content',
                'de' => 'Verknüpfte Inhalte',
                'fr' => 'Contenus liés',
                'nl' => 'Gekoppelde inhoud',
            ],
            'summary' => [
                'tr' => 'Metinler, ilgili sayfalara cümle içinden bağlanır.',
                'en' => 'Texts now link to related pages from within the sentence.',
                'de' => 'Texte verweisen aus dem Satz heraus auf passende Seiten.',
                'fr' => 'Les textes renvoient aux pages liées depuis la phrase même.',
                'nl' => 'Teksten verwijzen vanuit de zin naar verwante pagina\'s.',
            ],
            'changes' => [
                ['type' => 'new', 'text' => [
                    'tr' => 'Yazılardaki ilgili konular tek dokunuşla açılır.',
                    'en' => 'Related topics in articles open with one tap.',
                    'de' => 'Verwandte Themen in Artikeln öffnen sich mit einem Tipp.',
                    'fr' => 'Les sujets liés dans les articles s\'ouvrent d\'un seul geste.',
                    'nl' => 'Verwante onderwerpen in artikelen opent u met één tik.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Her sayfada en çok üç bağlantı yer alır; okuma akışı bölünmez.',
                    'en' => 'Each page carries at most three links, so reading is not interrupted.',
                    'de' => 'Jede Seite enthält höchstens drei Links, der Lesefluss bleibt erhalten.',
                    'fr' => 'Chaque page contient au plus trois liens, la lecture n\'est pas interrompue.',
                    'nl' => 'Elke pagina bevat hooguit drie links, zodat het lezen niet stokt.',
                ]],
            ],
        ],
        [
            'released_at' => '2026-12-10 10:00',
            'title' => [
                'tr' => 'Sertifikalar',
                'en' => 'Certificates',
                'de' => 'Zertifikate',
                'fr' => 'Certificats',
                'nl' => 'Certificaten',
            ],
            'summary' => [
                'tr' => 'Ürün sertifikaları sayfalarda okunur biçimde sunulur.',
                'en' => 'Product certificates are shown in a readable form on the pages.',
                'de' => 'Produktzertifikate sind auf den Seiten lesbar eingebunden.',
                'fr' => 'Les certificats des produits sont présentés de façon lisible sur les pages.',
                'nl' => 'Productcertificaten staan leesbaar op de pagina\'s.',
            ],
            'changes' => [
                ['type' => 'new', 'text' => [
                    'tr' => 'Seçeneklerin sertifikaları PDF olarak açılır.',
                    'en' => 'Certificates of options open as PDF files.',
                    'de' => 'Zertifikate der Optionen öffnen sich als PDF.',
                    'fr' => 'Les certificats des options s\'ouvrent en PDF.',
                    'nl' => 'Certificaten van opties openen als pdf.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Sertifika adresleri kalıcı ve okunaklı hale getirildi.',
                    'en' => 'Certificate addresses are now permanent and readable.',
                    'de' => 'Zertifikatsadressen sind jetzt dauerhaft und lesbar.',
                    'fr' => 'Les adresses des certificats sont désormais permanentes et lisibles.',
                    'nl' => 'Certificaatadressen zijn nu blijvend en leesbaar.',
                ]],
            ],
        ],
        [
            'released_at' => '2026-12-12 10:00',
            'title' => [
                'tr' => 'Mobil Uygulama',
                'en' => 'Mobile App',
                'de' => 'Mobile App',
                'fr' => 'Application mobile',
                'nl' => 'Mobiele app',
            ],
            'summary' => [
                'tr' => 'Mağaza telefonda uygulama gibi açılır.',
                'en' => 'The shop opens like an app on a phone.',
                'de' => 'Der Shop öffnet sich auf dem Telefon wie eine App.',
                'fr' => 'La boutique s\'ouvre comme une appli sur le téléphone.',
                'nl' => 'De winkel opent op de telefoon als een app.',
            ],
            'changes' => [
                ['type' => 'new', 'text' => [
                    'tr' => 'Uygulama ilk açılışta telefonunuzun dilini kullanır.',
                    'en' => 'On first launch the app uses your phone\'s language.',
                    'de' => 'Beim ersten Start nutzt die App die Sprache Ihres Telefons.',
                    'fr' => 'Au premier lancement, l\'appli utilise la langue de votre téléphone.',
                    'nl' => 'Bij de eerste start gebruikt de app de taal van uw telefoon.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Uygulamada reklam ve analiz çerezleri kapalı gelir.',
                    'en' => 'In the app, advertising and analytics cookies are off by default.',
                    'de' => 'In der App sind Werbe- und Analyse-Cookies standardmäßig aus.',
                    'fr' => 'Dans l\'appli, les cookies publicitaires et d\'analyse sont désactivés.',
                    'nl' => 'In de app staan advertentie- en analysecookies standaard uit.',
                ]],
            ],
        ],
        [
            'released_at' => '2026-12-14 10:00',
            'title' => [
                'tr' => 'Alt Bilgi ve Sürüm Geçmişi',
                'en' => 'Footer and Version History',
                'de' => 'Fußbereich und Versionsverlauf',
                'fr' => 'Pied de page et historique',
                'nl' => 'Voettekst en versiegeschiedenis',
            ],
            'summary' => [
                'tr' => 'Sayfa altı yeniden düzenlendi; Google puanı ve sürüm geçmişi eklendi.',
                'en' => 'The page footer was reorganised, with the Google rating and a version history added.',
                'de' => 'Der Seitenfuß wurde neu geordnet, mit Google-Bewertung und Versionsverlauf.',
                'fr' => 'Le pied de page a été réorganisé, avec la note Google et l\'historique des versions.',
                'nl' => 'De voettekst is opnieuw ingedeeld, met Google-beoordeling en versiegeschiedenis.',
            ],
            'changes' => [
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Sayfa altındaki bağlantılar gruplandı ve başlıkları sayfalara bağlandı.',
                    'en' => 'Footer links are grouped, and each heading leads to its page.',
                    'de' => 'Links im Seitenfuß sind gruppiert, jede Überschrift führt zur Seite.',
                    'fr' => 'Les liens du pied de page sont regroupés et chaque titre mène à sa page.',
                    'nl' => 'Voettekstlinks zijn gegroepeerd en elke kop leidt naar de pagina.',
                ]],
                ['type' => 'new', 'text' => [
                    'tr' => 'Google işletme puanı ve yorum sayısı görünür.',
                    'en' => 'The Google business rating and review count are shown.',
                    'de' => 'Google-Bewertung und Anzahl der Rezensionen sind sichtbar.',
                    'fr' => 'La note Google et le nombre d\'avis sont affichés.',
                    'nl' => 'De Google-score en het aantal beoordelingen zijn zichtbaar.',
                ]],
                ['type' => 'new', 'text' => [
                    'tr' => 'Bülten kaydı sayfa yenilenmeden de çalışır.',
                    'en' => 'Newsletter sign-up works with or without a page reload.',
                    'de' => 'Die Newsletter-Anmeldung funktioniert mit oder ohne Seitenneuladen.',
                    'fr' => 'L\'inscription à la lettre d\'information marche avec ou sans rechargement.',
                    'nl' => 'Nieuwsbriefinschrijving werkt met of zonder paginaverversing.',
                ]],
                ['type' => 'new', 'text' => [
                    'tr' => 'Canlı Destek ve Telegram bağlantıları eklendi.',
                    'en' => 'Live Support and Telegram links were added.',
                    'de' => 'Links zu Live-Support und Telegram wurden ergänzt.',
                    'fr' => 'Des liens vers l\'assistance en direct et Telegram ont été ajoutés.',
                    'nl' => 'Links naar Live Support en Telegram zijn toegevoegd.',
                ], 'link' => ['route' => 'contact', 'title' => 'contact_page.title']],
                ['type' => 'new', 'text' => [
                    'tr' => 'Sürüm geçmişi sayfası yayında.',
                    'en' => 'The version history page is live.',
                    'de' => 'Die Seite Versionsverlauf ist online.',
                    'fr' => 'La page d\'historique des versions est en ligne.',
                    'nl' => 'De pagina met versiegeschiedenis is live.',
                ], 'link' => ['route' => 'version.history', 'title' => 'version_history.title']],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Dokunmatik ekranlarda alt bilgi bağlantıları parmakla daha rahat seçilir.',
                    'en' => 'On touch screens, footer links are easier to tap.',
                    'de' => 'Auf Touchscreens lassen sich die Links im Seitenfuß leichter antippen.',
                    'fr' => 'Sur écran tactile, les liens du pied de page sont plus faciles à toucher.',
                    'nl' => 'Op touchscreens zijn de voettekstlinks makkelijker aan te tikken.',
                ]],
            ],
        ],
        [
            'released_at' => '2026-12-14 18:00',
            'title' => [
                'tr' => 'Fiyat Simgesi ve Bayilik',
                'en' => 'Price Sign and Dealership',
                'de' => 'Preiszeichen und Partnerprogramm',
                'fr' => 'Symbole des prix et concession',
                'nl' => 'Prijssymbool en dealerschap',
            ],
            'summary' => [
                'tr' => 'Fiyatlar lira simgesiyle yazılır, bayilik başvurusu tek sayfada toplandı.',
                'en' => 'Prices are written with the lira sign, and the dealership application now sits on one page.',
                'de' => 'Preise erscheinen mit dem Lira-Zeichen, die Händlerbewerbung steht jetzt auf einer Seite.',
                'fr' => 'Les prix s’écrivent avec le symbole de la livre turque, la candidature revendeur tient sur une seule page.',
                'nl' => 'Prijzen staan met het lirateken, en de dealeraanvraag staat nu op één pagina.',
            ],
            'changes' => [
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Fiyatlar ₺ simgesiyle gösterilir; her dilde para biriminin kendi yazımı kullanılır.',
                    'en' => 'Prices show the ₺ sign, and every language writes its currencies its own way.',
                    'de' => 'Preise zeigen das ₺-Zeichen, jede Sprache schreibt ihre Währungen auf ihre Weise.',
                    'fr' => 'Les prix affichent le symbole ₺, et chaque langue écrit les devises à sa manière.',
                    'nl' => 'Prijzen tonen het ₺-teken, en elke taal schrijft valuta op haar eigen manier.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Bayilik başvuru formu artık bayilik sayfasının sonunda yer alır.',
                    'en' => 'The dealership application form now sits at the end of the dealership page.',
                    'de' => 'Das Bewerbungsformular steht jetzt am Ende der Partnerprogramm-Seite.',
                    'fr' => 'Le formulaire de candidature figure désormais au bas de la page de la concession.',
                    'nl' => 'Het aanmeldformulier staat nu onderaan de pagina over het dealerschap.',
                ], 'link' => ['page' => 'plise-perde-bayilik']],
                ['type' => 'new', 'text' => [
                    'tr' => 'Alt bilgide logonun altında kısa bir tanıtım yazısı yer alır.',
                    'en' => 'A short description now sits under the logo in the footer.',
                    'de' => 'Unter dem Logo im Seitenfuß steht jetzt eine kurze Beschreibung.',
                    'fr' => 'Une courte présentation figure désormais sous le logo du pied de page.',
                    'nl' => 'Onder het logo in de voettekst staat nu een korte beschrijving.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Alt bilgideki sistem, kullanım alanı ve karşılaştırma bağlantıları yedişer sayfaya indi.',
                    'en' => 'The footer lists seven pages each for systems, uses and comparisons.',
                    'de' => 'Der Seitenfuß nennt je sieben Seiten für Systeme, Einsatzbereiche und Vergleiche.',
                    'fr' => 'Le pied de page cite sept pages pour les systèmes, les usages et les comparatifs.',
                    'nl' => 'De voettekst noemt zeven pagina’s voor systemen, toepassingen en vergelijkingen.',
                ]],
                ['type' => 'new', 'text' => [
                    'tr' => 'Dil değişince fiyatlar o dilin para biriminde görünür: dolar, euro ya da lira.',
                    'en' => 'When the language changes, prices appear in its currency: dollar, euro or lira.',
                    'de' => 'Wechselt die Sprache, erscheinen die Preise in ihrer Währung: Dollar, Euro oder Lira.',
                    'fr' => 'Quand la langue change, les prix s’affichent dans sa devise : dollar, euro ou livre turque.',
                    'nl' => 'Wisselt de taal, dan staan de prijzen in haar valuta: dollar, euro of lira.',
                ]],
            ],
        ],
        [
            'released_at' => '2026-12-14 19:00',
            'title' => [
                'tr' => 'Kumaş Bulucu',
                'en' => 'Fabric Finder',
                'de' => 'Stoff-Finder',
                'fr' => 'Sélecteur de tissu',
                'nl' => 'Stofkiezer',
            ],
            'summary' => [
                'tr' => 'Ana sayfada bir ihtiyaca dokunmak, ona uyan kategorileri hemen altta açar.',
                'en' => 'On the home page, tapping a need opens the categories that answer it right below.',
                'de' => 'Auf der Startseite öffnet ein Tipp auf ein Bedürfnis direkt darunter die passenden Kategorien.',
                'fr' => 'Sur la page d’accueil, toucher un besoin ouvre juste en dessous les catégories adaptées.',
                'nl' => 'Op de startpagina opent een tik op een behoefte direct eronder de passende categorieën.',
            ],
            'changes' => [
                ['type' => 'new', 'text' => [
                    'tr' => 'Ana sayfadaki Kumaş Bulucu ile güneş, karartma, gizlilik, ışık süzme ve yalıtım ihtiyacına göre kategori seçilir.',
                    'en' => 'The Fabric Finder on the home page picks a category by need: sun, darkening, privacy, filtered light or insulation.',
                    'de' => 'Der Stoff-Finder auf der Startseite wählt eine Kategorie nach Bedürfnis: Sonne, Verdunkelung, Sichtschutz, gefiltertes Licht oder Dämmung.',
                    'fr' => 'Le sélecteur de tissu de la page d’accueil choisit une catégorie selon le besoin : soleil, obscurcissement, intimité, lumière filtrée ou isolation.',
                    'nl' => 'De stofkiezer op de startpagina kiest een categorie op basis van behoefte: zon, verduistering, privacy, gefilterd licht of isolatie.',
                ], 'link' => ['route' => 'home', 'title' => 'store.home.finder_title']],
            ],
        ],
        [
            'released_at' => '2026-12-14 23:00',
            'title' => [
                'tr' => 'Yeni Modeller ve Düzenlemeler',
                'en' => 'New Models and Refinements',
                'de' => 'Neue Modelle und Verbesserungen',
                'fr' => 'Nouveaux modèles et améliorations',
                'nl' => 'Nieuwe modellen en verbeteringen',
            ],
            'summary' => [
                'tr' => 'Gece gündüz ve düet perdeler eklendi, ana sayfa modelleri ve fiyatları tek bakışta gösteriyor.',
                'en' => 'Day and night and duette blinds were added, and the home page shows models and prices at a glance.',
                'de' => 'Tag-Nacht- und Duo-Plissees sind neu, die Startseite zeigt Modelle und Preise auf einen Blick.',
                'fr' => 'Les stores jour et nuit et duo arrivent, et la page d’accueil montre modèles et prix d’un coup d’œil.',
                'nl' => 'Dag-nacht- en duo-plissés zijn nieuw, en de startpagina toont modellen en prijzen in één oogopslag.',
            ],
            'changes' => [
                ['type' => 'new', 'text' => [
                    'tr' => 'Gece gündüz kategorisinde tül ile beş farklı kumaşı birleştiren çiftli perdeler satışta.',
                    'en' => 'The day and night category now sells double blinds that pair sheer with five different fabrics.',
                    'de' => 'In der Tag-Nacht-Kategorie gibt es jetzt Doppelplissees, die Voile mit fünf verschiedenen Stoffen verbinden.',
                    'fr' => 'La catégorie jour et nuit propose des stores doubles associant le voilage à cinq tissus différents.',
                    'nl' => 'In de dag-nachtcategorie zijn nu dubbele plissés te koop die vitrage met vijf verschillende stoffen combineren.',
                ]],
                ['type' => 'new', 'text' => [
                    'tr' => 'Düet kategorisine beyaz, krem, gri ve antrasit renklerde dört perde eklendi.',
                    'en' => 'Four duette blinds in white, cream, gray and anthracite joined the duette category.',
                    'de' => 'Die Duo-Kategorie hat vier Plissees in Weiß, Creme, Grau und Anthrazit dazubekommen.',
                    'fr' => 'Quatre stores duo en blanc, crème, gris et anthracite rejoignent la catégorie duo.',
                    'nl' => 'De duo-categorie kreeg vier plissés in wit, crème, grijs en antraciet.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Ana sayfada modeller kaydırılabilir bir şeritte, fiyatlar ise kategori sekmelerinde listelenir.',
                    'en' => 'On the home page, models sit in a scrollable strip and prices are listed in category tabs.',
                    'de' => 'Auf der Startseite stehen die Modelle in einem scrollbaren Band, die Preise in Kategorie-Reitern.',
                    'fr' => 'Sur la page d’accueil, les modèles défilent dans un bandeau et les prix s’affichent par onglets de catégorie.',
                    'nl' => 'Op de startpagina staan de modellen in een scrollbare strook en de prijzen in categorietabbladen.',
                ], 'link' => ['route' => 'home', 'title' => 'store.home.models_nav']],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Sık sorulan sorular sayfasında her soru doğrudan ana başlığın altında yer alır.',
                    'en' => 'On the frequently asked questions page, every question sits directly under the main heading.',
                    'de' => 'Auf der Seite mit häufigen Fragen steht jede Frage direkt unter der Hauptüberschrift.',
                    'fr' => 'Sur la page des questions fréquentes, chaque question se place directement sous le titre principal.',
                    'nl' => 'Op de pagina met veelgestelde vragen staat elke vraag direct onder de hoofdkop.',
                ], 'link' => ['page' => 'sikca-sorulan-sorular']],
                ['type' => 'fix', 'text' => [
                    'tr' => 'Sürüm geçmişi sayfası yeniden açılıyor; blog konularındaki bağlantılar her dilde doğru sayfaya gider.',
                    'en' => 'The version history page opens again, and links in blog topics lead to the right page in every language.',
                    'de' => 'Die Seite mit dem Versionsverlauf öffnet sich wieder, Links in Blog-Themen führen in jeder Sprache zur richtigen Seite.',
                    'fr' => 'La page de l’historique des versions s’ouvre de nouveau, et les liens des thèmes du blog mènent à la bonne page dans chaque langue.',
                    'nl' => 'De pagina met de versiegeschiedenis opent weer, en links in blogonderwerpen leiden in elke taal naar de juiste pagina.',
                ]],
            ],
        ],
        [
            'released_at' => '2026-12-15 14:00',
            'title' => [
                'tr' => 'Kumaş Numunesi ve Yeni Ödeme Düzeni',
                'en' => 'Fabric Samples and a New Checkout',
                'de' => 'Stoffmuster und neue Kasse',
                'fr' => 'Échantillons de tissu et nouveau paiement',
                'nl' => 'Stofstalen en een nieuwe kassa',
            ],
            'summary' => [
                'tr' => 'Kumaş numuneleri ücretsiz istenebilir; ödeme ve sipariş sayfaları yeni bir düzene geçti.',
                'en' => 'Fabric samples are free to request. The checkout and order pages have a new layout.',
                'de' => 'Stoffmuster sind kostenlos erhältlich, Kasse und Bestellseite haben ein neues Layout.',
                'fr' => 'Les échantillons de tissu sont gratuits. Les pages de paiement et de commande ont une nouvelle mise en page.',
                'nl' => 'Stofstalen zijn gratis aan te vragen. De kassa en de bestelpagina hebben een nieuwe indeling.',
            ],
            'changes' => [
                ['type' => 'new', 'text' => [
                    'tr' => 'Otuz bir kumaşın numunesi ücretsiz istenir; numune zarfı kargoyla adrese gelir.',
                    'en' => 'Samples of thirty-one fabrics are free to request, and the sample envelope arrives by courier.',
                    'de' => 'Muster von einunddreißig Stoffen sind kostenlos, der Musterumschlag kommt per Paketdienst.',
                    'fr' => 'Les échantillons de trente et un tissus sont gratuits, et l’enveloppe arrive par transporteur.',
                    'nl' => 'Stalen van eenendertig stoffen zijn gratis aan te vragen, en de envelop komt per koerier.',
                ], 'link' => ['route' => 'samples', 'title' => 'samples.title']],
                ['type' => 'new', 'text' => [
                    'tr' => 'Tavan tipi perde çubuğu, cam balkon kancası ve bant sökücü sprey yedek parça olarak satışta.',
                    'en' => 'New spare parts: a ceiling control rod, a glass balcony hook and tape remover spray.',
                    'de' => 'Ein Bedienstab für Deckenplissees, ein Glasbalkon-Haken und ein Klebebandentferner-Spray sind jetzt als Ersatzteile erhältlich.',
                    'fr' => 'Nouvelles pièces détachées : canne de manœuvre pour plafond, crochet pour balcon vitré et spray dissolvant.',
                    'nl' => 'Nieuwe onderdelen: een bedieningsstang voor plafondplissés, een haak voor glazen balkons en tape-verwijderspray.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Geniş ekranda ödeme özeti yanda sabit kalır; havale seçilince banka hesabı siparişten önce görünür.',
                    'en' => 'Wide screens keep the checkout summary at the side. A bank transfer shows the account before ordering.',
                    'de' => 'Auf breiten Bildschirmen bleibt die Übersicht seitlich stehen. Bei Überweisung erscheint das Konto vor der Bestellung.',
                    'fr' => 'Sur grand écran, le récapitulatif reste sur le côté. Le virement affiche le compte avant la commande.',
                    'nl' => 'Op brede schermen blijft het overzicht aan de zijkant. Bij overschrijving staat de rekening al vóór de bestelling.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Sipariş sayfası, siparişin bulunduğu aşamayı numaralı bir şeritte gösterir; belgeler tek listeden indirilir.',
                    'en' => 'The order page marks the current stage on a numbered strip. Documents download from one list.',
                    'de' => 'Die Bestellseite zeigt den aktuellen Schritt auf einer nummerierten Leiste. Dokumente stehen in einer Liste zum Download.',
                    'fr' => 'La page de commande montre l’étape en cours sur une frise numérotée. Les documents se téléchargent depuis une seule liste.',
                    'nl' => 'De bestelpagina toont de huidige stap op een genummerde balk, en documenten staan in één downloadlijst.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Sepette ücretsiz kargoya kalan tutar bir ölçü çizgisinde görünür.',
                    'en' => 'In the cart, the amount left for free shipping appears on a measuring line.',
                    'de' => 'Im Warenkorb erscheint der Betrag bis zum kostenlosen Versand auf einer Maßlinie.',
                    'fr' => 'Dans le panier, le montant restant pour la livraison gratuite s’affiche sur une ligne graduée.',
                    'nl' => 'In de winkelwagen staat het bedrag tot gratis verzending op een meetlijn.',
                ], 'link' => ['route' => 'cart', 'title' => 'store.cart.title']],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Yasal metinler sayfanın tam genişliğini kullanır.',
                    'en' => 'Legal texts use the full width of the page.',
                    'de' => 'Rechtstexte nutzen die volle Seitenbreite.',
                    'fr' => 'Les textes juridiques occupent toute la largeur de la page.',
                    'nl' => 'Juridische teksten gebruiken de volle paginabreedte.',
                ]],
            ],
        ],
        [
            'released_at' => '2026-12-16 08:00',
            'title' => [
                'tr' => 'Yeni Ürün Sayfası Düzeni',
                'en' => 'A New Product Page Layout',
                'de' => 'Neues Layout der Produktseite',
                'fr' => 'Nouvelle mise en page des fiches produit',
                'nl' => 'Nieuwe indeling van de productpagina',
            ],
            'summary' => [
                'tr' => 'Ürün sayfasındaki sekmeler, değerlendirmeler ve teslimat bilgisi yeni bir düzene geçti.',
                'en' => 'The tabs, reviews and delivery details on product pages have a new layout.',
                'de' => 'Reiter, Bewertungen und Lieferangaben der Produktseite haben ein neues Layout.',
                'fr' => 'Les onglets, les avis et les informations de livraison des fiches produit ont une nouvelle mise en page.',
                'nl' => 'De tabbladen, beoordelingen en levergegevens op productpagina\'s hebben een nieuwe indeling.',
            ],
            'changes' => [
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Garanti süreleri ay olarak ayrı kutularda görünür; teknik özellikler geniş ekranda iki sütundur.',
                    'en' => 'Warranty periods appear in months in separate boxes. Technical details form two columns on wide screens.',
                    'de' => 'Garantiezeiten stehen in Monaten in eigenen Feldern. Technische Daten bilden auf breiten Bildschirmen zwei Spalten.',
                    'fr' => 'Les durées de garantie s’affichent en mois dans des cases séparées. Les caractéristiques forment deux colonnes sur grand écran.',
                    'nl' => 'Garantietermijnen staan in maanden in aparte vakken. Technische gegevens vormen op brede schermen twee kolommen.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Değerlendirmeler yıldıza ve fotoğrafa göre süzülür; doğrulanmış alıcı işareti ve sipariş edilen seçenekler görünür.',
                    'en' => 'Reviews can be filtered by stars and photos. Verified buyers and the ordered options are marked.',
                    'de' => 'Bewertungen lassen sich nach Sternen und Fotos filtern. Verifizierte Käufer und bestellte Optionen sind gekennzeichnet.',
                    'fr' => 'Les avis se filtrent par étoiles et par photos. Les acheteurs vérifiés et les options commandées sont indiqués.',
                    'nl' => 'Beoordelingen zijn te filteren op sterren en foto\'s. Geverifieerde kopers en de bestelde opties zijn gemarkeerd.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Ölçüye özel üründe kargoya teslim günü, ürünün üretim süresine göre hesaplanır.',
                    'en' => 'For made-to-measure products, the courier hand-over day follows the product\'s production time.',
                    'de' => 'Bei Maßanfertigungen richtet sich der Übergabetag an den Paketdienst nach der Fertigungszeit des Produkts.',
                    'fr' => 'Pour les produits sur mesure, le jour de remise au transporteur suit le délai de fabrication du produit.',
                    'nl' => 'Bij maatwerk volgt de dag van overdracht aan de koerier de productietijd van het product.',
                ]],
                ['type' => 'improvement', 'text' => [
                    'tr' => 'Her ürünün adının altında o ürüne özgü kısa bir açıklama yer alır.',
                    'en' => 'Each product name now has a short description of that product beneath it.',
                    'de' => 'Unter jedem Produktnamen steht nun eine kurze Beschreibung des Produkts.',
                    'fr' => 'Chaque nom de produit est suivi d’une courte description propre à ce produit.',
                    'nl' => 'Onder elke productnaam staat nu een korte beschrijving van dat product.',
                ]],
            ],
        ],
    ],
];
