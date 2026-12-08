<?php

declare(strict_types=1);

/*
| Page-specific internal links (ADR-0789, spec 091). The engine reads a page's own title, summary and text and links the few pages
| that really belong to it; nothing here is a quota: a page gets as many links (0 to `max`) as clear matches exist.
*/
return [
    // The "related pages" box below a page (and its Markdown section). Off: links are written inside the paragraphs themselves, which is
    // the only internal linking the shop shows; the engine, tables and panel section stay for a later, deliberate use.
    'enabled' => false,

    // Most links one page shows.
    'max' => 3,

    // Lowest score (0-100) a candidate needs, and the share of the best score a further link must reach.
    'min_score' => 38,
    'relative_floor' => 0.6,

    // Lowest score for pages whose own words rarely name another page, so a clear but quiet match still counts: source group => score.
    // A province page talks about measuring, installation and delivery, not about the names of other pages; a comparison names its rival.
    'min_score_by_group' => [
        'page:service_region' => 22,
        'page:service_offering' => 28,
        'page:comparison_item' => 28,
        'page:system' => 28,
        'page:corporate' => 28,
        'page:standard' => 28,
        'category' => 30,
        'page:usage_area' => 30,
        'page:mounting' => 28,
        'page:info' => 30,
        'page:catalog' => 30,
        'post' => 34,
    ],

    // Points taken from a match found in the default language before it is offered in another language (the language's own matches win ties).
    'carried_penalty' => 4,

    // Most links of one type on a page.
    'per_type_cap' => 2,

    // Weight mass of distinctive words that counts as a full match (a word's weight is its inverse document frequency).
    'full_match_mass' => 4.0,

    // One whole word counts as evidence when its weight reaches this share of a full match; a word matched only by its stem counts this share of its weight.
    'evidence_exact_share' => 0.6,
    'stem_match_weight' => 0.5,

    // Words are compared by their first letters, which folds plural and case endings together (per language).
    'stem_length' => ['tr' => 4, 'en' => 5, 'de' => 6, 'fr' => 5, 'nl' => 5],
    'min_word_length' => 3,

    // Score added when the kinds of the two pages belong together: source group => target group => points.
    // A group is the content type (product, category, post) or `page:<kind>` for a page.
    'affinity' => [
        'product' => ['category' => 8, 'page:guide' => 6, 'page:mounting' => 5, 'page:system' => 5, 'post' => 4, 'product' => 3],
        'category' => ['product' => 8, 'page:guide' => 6, 'page:system' => 5, 'page:catalog' => 5, 'post' => 4, 'category' => 3],
        'post' => ['category' => 7, 'product' => 7, 'page:guide' => 6, 'page:mounting' => 4, 'post' => 3],
        'page:guide' => ['product' => 7, 'category' => 7, 'page:mounting' => 5, 'post' => 4, 'page:guide' => 3],
        'page:mounting' => ['product' => 6, 'category' => 6, 'page:guide' => 6, 'page:mounting' => 3],
        'page:service_region' => ['category' => 7, 'product' => 6, 'page:service_offering' => 6, 'page:service_region' => 3],
        'page:service_offering' => ['page:service_region' => 6, 'category' => 5, 'product' => 4],
        'page:usage_area' => ['category' => 7, 'product' => 7, 'page:guide' => 4, 'page:usage_area' => 3],
        'page:system' => ['product' => 7, 'category' => 7, 'page:comparison_item' => 5, 'page:system' => 3],
        'page:comparison_item' => ['page:system' => 6, 'product' => 5, 'category' => 5, 'page:comparison_item' => 3],
    ],

    // Page kinds that are never offered as a target (the home page, hubs of brands and contracts).
    'excluded_page_kinds' => ['home'],

    // Admin search labels of the types.
    'type_labels' => ['product' => 'Ürün', 'category' => 'Kategori', 'page' => 'Sayfa', 'post' => 'Yazı'],

    // Seconds one link address may take in `related-links:audit --base`.
    'audit_timeout_seconds' => 30,

    // How long the shared candidate pool of one language may live in the cache (it is also rebuilt whenever a page or address changes).
    'pool_ttl_seconds' => 3600,

    // Most results of an admin search.
    'search_limit' => 20,

    // Words that carry no topic, per language (folded to plain letters).
    'stop_words' => [
        'tr' => ['ile', 'icin', 'olan', 'olarak', 'veya', 'daha', 'gibi', 'bir', 'bu', 'su', 'ise', 'ancak', 'kadar', 'sonra', 'once', 'her', 'tum', 'hem', 'cok', 'en', 'nasil', 'nedir', 'neden', 'hangi', 'ne', 'mi', 'mu', 'da', 'de', 'ya', 'ki', 'sizin', 'siz', 'biz', 'bizim', 'ona', 'onun', 'ise', 'yok', 'var', 'olur', 'olmaz', 'edin', 'edilir', 'yapilir', 'sayfa', 'sayfasi', 'bilgi', 'bilgileri'],
        'en' => ['the', 'and', 'for', 'with', 'from', 'that', 'this', 'are', 'was', 'were', 'you', 'your', 'our', 'can', 'will', 'have', 'has', 'not', 'but', 'all', 'any', 'how', 'what', 'why', 'which', 'when', 'its', 'into', 'than', 'then', 'also', 'more', 'most', 'each', 'page', 'pages', 'about'],
        'de' => ['der', 'die', 'das', 'und', 'mit', 'fur', 'von', 'ist', 'sind', 'ein', 'eine', 'einen', 'einer', 'dem', 'den', 'des', 'auf', 'bei', 'oder', 'auch', 'nicht', 'wie', 'was', 'wir', 'sie', 'ihr', 'ihre', 'nach', 'aus', 'zum', 'zur', 'als', 'uber', 'mehr', 'seite', 'seiten'],
        'fr' => ['les', 'des', 'une', 'pour', 'avec', 'dans', 'est', 'sont', 'par', 'sur', 'que', 'qui', 'vous', 'votre', 'vos', 'nous', 'notre', 'nos', 'aux', 'ces', 'ses', 'son', 'leur', 'pas', 'plus', 'comme', 'mais', 'tout', 'tous', 'page', 'pages'],
        'nl' => ['het', 'een', 'van', 'voor', 'met', 'dat', 'die', 'dit', 'zijn', 'bent', 'wij', 'jullie', 'uw', 'ons', 'onze', 'ook', 'naar', 'bij', 'als', 'maar', 'niet', 'meer', 'alle', 'door', 'over', 'wat', 'hoe', 'pagina', 'paginas'],
    ],
];
