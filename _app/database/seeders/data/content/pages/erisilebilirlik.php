<?php

declare(strict_types=1);

/*
| A draft: an accessibility statement declares a level of conformity, so it is published only after an audit and legal check. No
| level is claimed.
*/
return [
    'publish' => false,
    'locales' => [
        'tr' => [
            'summary' => 'Sitenin erişilebilirlik durumu ve geri bildirim yolu.',
            'blocks' => [
                '<p>Sitemizin herkes tarafından kullanılabilmesi için çalışıyoruz. Bu beyan, bağımsız bir uygunluk değerlendirmesi yapıldığı anlamına gelmez.</p>',
                '## Gözettiğimiz Noktalar',
                "<ul>\n<li>Klavye ile gezinme</li>\n<li>Anlamlı başlık yapısı ve görsel açıklamaları</li>\n<li>Okunabilir renk karşıtlığı</li>\n<li>Hareket azaltma tercihine uyum</li>\n</ul>",
                '## Bir Engelle Karşılaştığınızda',
                '<p>Hangi sayfada, hangi cihaz ve yardımcı teknolojiyle sorun yaşadığınızı <a href="{link:page:contact}">bize yazın</a>. İhtiyacınız olan bilgiyi veya işlemi başka bir yoldan sağlamaya çalışırız.</p>',
            ],
        ],
        'en' => [
            'summary' => 'How accessible the site is and how to tell us about a barrier.',
            'blocks' => [
                '<p>We work to make our site usable by everyone. This statement does not mean that an independent conformity assessment has been carried out.</p>',
                '## What We Pay Attention To',
                "<ul>\n<li>Keyboard navigation</li>\n<li>A meaningful heading structure and image descriptions</li>\n<li>Readable color contrast</li>\n<li>Respecting the reduced motion preference</li>\n</ul>",
                '## If You Meet a Barrier',
                '<p><a href="{link:page:contact}">Write to us</a> with the page, device and assistive technology involved. We will try to provide the information or action you need in another way.</p>',
            ],
        ],
        'de' => [
            'summary' => 'Stand der Barrierefreiheit und Meldeweg.',
            'blocks' => [
                '<p>Wir arbeiten daran, dass alle unsere Website nutzen können. Diese Erklärung bedeutet nicht, dass eine unabhängige Konformitätsprüfung durchgeführt wurde.</p>',
                '## Worauf wir achten',
                "<ul>\n<li>Bedienung per Tastatur</li>\n<li>Sinnvolle Überschriftenstruktur und Bildbeschreibungen</li>\n<li>Gut lesbarer Farbkontrast</li>\n<li>Berücksichtigung der Einstellung für reduzierte Bewegung</li>\n</ul>",
                '## Wenn Sie auf eine Barriere stoßen',
                '<p><a href="{link:page:contact}">Schreiben Sie uns</a>, auf welcher Seite, mit welchem Gerät und welcher Hilfstechnik das Problem auftritt. Wir versuchen, Ihnen die Information oder den Vorgang auf anderem Weg bereitzustellen.</p>',
            ],
        ],
        'fr' => [
            'summary' => 'L’accessibilité du site et comment signaler un obstacle.',
            'blocks' => [
                '<p>Nous travaillons à rendre notre site utilisable par tous. Cette déclaration ne signifie pas qu’une évaluation de conformité indépendante a été réalisée.</p>',
                '## Nos points d’attention',
                "<ul>\n<li>La navigation au clavier</li>\n<li>Une structure de titres claire et des descriptions d’images</li>\n<li>Un contraste de couleurs lisible</li>\n<li>Le respect de la préférence de réduction des animations</li>\n</ul>",
                '## Si vous rencontrez un obstacle',
                '<p><a href="{link:page:contact}">Écrivez-nous</a> en précisant la page, l’appareil et la technologie d’assistance concernés. Nous tâcherons de vous fournir l’information ou l’opération autrement.</p>',
            ],
        ],
        'nl' => [
            'summary' => 'Hoe toegankelijk de site is en hoe u een drempel meldt.',
            'blocks' => [
                '<p>Wij werken eraan dat iedereen onze site kan gebruiken. Deze verklaring betekent niet dat er een onafhankelijke toetsing is uitgevoerd.</p>',
                '## Waar wij op letten',
                "<ul>\n<li>Bediening met het toetsenbord</li>\n<li>Een zinvolle kopstructuur en beschrijvingen van afbeeldingen</li>\n<li>Leesbaar kleurcontrast</li>\n<li>Rekening houden met de voorkeur voor minder beweging</li>\n</ul>",
                '## Stuit u op een drempel?',
                '<p><a href="{link:page:contact}">Schrijf ons</a> om welke pagina, welk apparaat en welke hulptechnologie het gaat. Wij proberen u de informatie of handeling op een andere manier te bieden.</p>',
            ],
        ],
    ],
];
