<?php

declare(strict_types=1);

/**
 * Product search ranking and logging (docs/03-domain/search.md ARA-28, ARA-29, ARA-57; Q-112 proposed defaults).
 */
return [
    // Score points per kind of text match; a synonym match scores like the typed word minus "synonym_penalty" per list position.
    'weights' => [
        'exact_sku' => 1000,
        'exact_name' => 900,
        // The beginning of a stock code (ARA-17) ranks above any text match but below the whole code.
        'partial_sku' => 500,
        'prefix' => 300,
        'word_start' => 200,
        'contains' => 100,
        'synonym_penalty' => 5,
        // Every name or stock code match ranks above a product found only through its other texts (category, options, tags, description).
        'name_tier' => 500,
        // Score of one word of a query per field it is found in, as a whole word / the start of a word / inside a word.
        'fields' => [
            'title' => ['word' => 100, 'start' => 70, 'inside' => 40],
            'keywords' => ['word' => 50, 'start' => 35, 'inside' => 20],
            'summary' => ['word' => 30, 'start' => 20, 'inside' => 0],
            'body' => ['word' => 15, 'start' => 10, 'inside' => 0],
        ],
        // A word that only matched in a stripped form ("perdeler" as "perde") scores this much less.
        'stem_penalty' => 5,
        // The title of a content page that is, starts with or holds the whole query.
        'title_is_query' => 400,
        'title_starts_with_query' => 200,
        'title_holds_query' => 100,
        // A sellable product beats an out-of-stock one with a similar text match.
        'in_stock' => 150,
        // Units sold inside the window add this many points each, up to "sales_cap" points in all.
        'per_sold_unit' => 3,
        'sales_cap' => 60,
    ],

    // Suggestions per group while the `search.suggest_limit_per_group` setting lacks the key.
    'suggest_fallback_limits' => ['product' => 6, 'other' => 3],

    // Days of orders that count as "selling well".
    'sales_window_days' => 90,

    // Text-ranked candidates that are also scored on stock and sales (price and stock are read per product).
    'rerank_pool' => 48,

    // Seconds a product's in-stock answer is reused for ranking (live search asks for it on every keystroke).
    'stock_cache_seconds' => 60,

    // Product matches a search keeps when the caller names no limit.
    'max_results' => 24,

    // Product hits a search keeps at most; the results page splits them into pages of `appearance.products_per_page`.
    'results_pool' => 240,

    // Matches of one content group the results page lists at most, and how many of them show before "see all".
    'content_page_limit' => 50,
    'content_page_preview' => 5,

    // Searchable texts of products and content are kept this long at most; a content change replaces them at once.
    'corpus_cache_seconds' => 300,

    // Different words of one long text (description, page body) that take part in the search.
    'body_word_limit' => 4000,

    // Candidates read per place of the popular list, because a term that finds nothing today is left out.
    'popular_candidate_factor' => 3,

    // The localized storefront pages (config/store_pages.php) the search offers: the language keys of each page's heading and
    // introduction. The further words that find a page are in lang/{locale}/search_pages.php.
    'store_pages' => [
        'contact' => ['title' => 'contact_page.title', 'summary' => 'contact_page.intro'],
        'appointment.request' => ['title' => 'store.appointment.title', 'summary' => 'store.appointment.intro'],
        'samples' => ['title' => 'samples.title', 'summary' => 'samples.intro'],
        'dealer.application' => ['title' => 'store.dealer.title', 'summary' => 'store.dealer.intro'],
        'order.lookup' => ['title' => 'store.lookup.title', 'summary' => 'store.lookup.intro'],
        'finder' => ['title' => 'finder.title', 'summary' => 'finder.intro'],
        'store.reviews' => ['title' => 'product_reviews.page.title', 'summary' => 'product_reviews.page.intro'],
    ],

    // Question and filler words (folded) that a query need not find, unless it consists of nothing else.
    'stopwords' => [
        'tr' => ['nasil', 'nedir', 'ne', 'midir', 'mi', 'mu', 'nerede', 'neden', 'hangi', 'kac', 'icin', 'ile', 've', 'veya', 'bir', 'bu', 'alinir', 'alinmali', 'yapilir', 'olur', 'olmali'],
        'en' => ['how', 'what', 'is', 'are', 'the', 'a', 'an', 'to', 'of', 'for', 'do', 'does', 'i', 'my', 'can', 'which', 'where', 'and', 'or', 'with'],
        'de' => ['wie', 'was', 'ist', 'sind', 'der', 'die', 'das', 'ein', 'eine', 'zu', 'fur', 'und', 'oder', 'ich', 'man', 'mein', 'meine', 'wo', 'welche', 'welches', 'mit'],
        'fr' => ['comment', 'quoi', 'que', 'qu', 'est', 'le', 'la', 'les', 'un', 'une', 'de', 'des', 'du', 'pour', 'et', 'ou', 'je', 'mon', 'ma', 'quel', 'quelle', 'l', 'd', 'avec'],
        'nl' => ['hoe', 'wat', 'is', 'zijn', 'de', 'het', 'een', 'voor', 'en', 'of', 'ik', 'mijn', 'waar', 'welke', 'welk', 'met'],
    ],

    // Endings (folded) a word may lose so plurals and cases are found: "perdeler" finds "perde". The longest fitting endings are tried.
    'suffixes' => [
        'tr' => ['lerinin', 'larinin', 'lerinden', 'larindan', 'leri', 'lari', 'ler', 'lar', 'nin', 'nun', 'den', 'dan', 'ten', 'tan', 'de', 'da', 'si', 'su', 'yi', 'yu', 'ye', 'ya', 'li', 'lu', 'i', 'u'],
        'en' => ['ing', 'es', 's'],
        'de' => ['ern', 'en', 'er', 'es', 'e', 'n', 's'],
        'fr' => ['es', 'x', 's', 'e'],
        'nl' => ['en', 'es', 's', 'e'],
    ],

    // A word keeps at least this many letters when an ending is cut; a one-letter ending needs one more.
    'stem_min_length' => 4,

    // Words of a query that take part in the search; the rest is ignored.
    'max_terms' => 10,

    // Queries each list of the search analytics screen shows (the most searched ones first).
    'analytics_row_limit' => 50,

    // How many terms the search report charts draw.
    'analytics_chart_terms' => 10,

    // Server-side timing of the live suggestions (ARA-58, ARA-03): how many recent measurements are kept, the p95 target, the
    // p95 and catalogue size above which a FULLTEXT index is due (Q-112), and how many samples a verdict needs.
    'latency' => [
        'sample_size' => 500,
        'min_samples' => 20,
        'target_p95_ms' => 50,
        'fulltext_p95_ms' => 200,
        'fulltext_product_count' => 5000,
    ],

    // Months a raw search_queries row is kept (docs/04-database/data-retention.md, Q-112 proposed default); null keeps rows forever.
    'query_retention_months' => 12,
];
