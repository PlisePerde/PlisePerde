<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Google Merchant Center feeds (docs/07-seo-geo/merchant-center.md §1)
|--------------------------------------------------------------------------
| One feed per country. A feed is produced when its zone is active and the zone's currency is the feed's currency; a zone cannot
| be activated before its VAT mode is decided (Q-15), so the EUR and USD feeds are ready here but stay off while their zones are
| off. The file name is google-products-{key}.tsv under the feed route.
*/

return [
    'feeds' => [
        'tr' => ['country' => 'TR', 'locale' => 'tr', 'currency' => 'TRY', 'zone' => 'tr'],
        'de' => ['country' => 'DE', 'locale' => 'de', 'currency' => 'EUR', 'zone' => 'eu'],
        'nl' => ['country' => 'NL', 'locale' => 'nl', 'currency' => 'EUR', 'zone' => 'eu'],
        'fr' => ['country' => 'FR', 'locale' => 'fr', 'currency' => 'EUR', 'zone' => 'eu'],
        'us' => ['country' => 'US', 'locale' => 'en', 'currency' => 'USD', 'zone' => 'us'],
    ],

    // Where "open Merchant Center" leads. The account and the issue tab are chosen after signing in there.
    'console_url' => 'https://merchants.google.com/',

    'directory' => 'feeds',

    /*
    | A failed queued feed run is tried again after base_seconds, then base_seconds * factor, and so on (exponential), for at most
    | `tries` runs in all; the scheduled `merchant:feed` run stays the last resort. The newest `history_size` failures of a feed are kept
    | and shown on the Merchant screen (ADR-0402).
    */
    'retry' => ['tries' => 4, 'base_seconds' => 60, 'factor' => 5, 'history_size' => 20],

    'title_max_length' => 150,

    'description_max_length' => 5000,

    'additional_images_max' => 10,

    /*
    | Google product category written when neither the product's category nor any parent has one (empty = column left empty).
    */
    'default_google_category' => null,

    /*
    | Name of the shipping service in the `shipping` column (country:region:service:price).
    */
    'shipping_service' => 'Standard',

    'custom_label_count' => 5,

    /*
    | Sales phrases Google refuses in titles and descriptions (GMC-15), per language; a product using one is listed in the
    | missing-field report so the editor can rewrite it. Matched without regard to case.
    */
    'promotional_phrases' => [
        'tr' => ['ücretsiz kargo', 'indirim', 'en ucuz', 'kampanya', 'fırsat'],
        'en' => ['free shipping', 'discount', 'cheapest', 'sale', 'best price'],
        'de' => ['kostenloser versand', 'rabatt', 'billigste', 'angebot', 'bestpreis'],
        'fr' => ['livraison gratuite', 'remise', 'moins cher', 'promo', 'meilleur prix'],
        'nl' => ['gratis verzending', 'korting', 'goedkoopste', 'aanbieding', 'beste prijs'],
    ],

    // Smallest side of a main picture Google recommends; smaller ones are reported.
    'image_min_side' => 800,

    // Seconds a price, stock or campaign change waits before the queued feed refresh runs, so a burst of changes is one run.
    'event_delay_seconds' => 120,

    'columns' => [
        'id', 'item_group_id', 'title', 'description', 'link', 'image_link', 'additional_image_link', 'price', 'sale_price', 'sale_price_effective_date', 'availability', 'brand', 'condition',
        'color', 'size', 'material', 'gtin', 'mpn', 'identifier_exists', 'google_product_category', 'product_type', 'custom_label_0', 'custom_label_1', 'custom_label_2', 'custom_label_3', 'custom_label_4',
        'shipping', 'min_handling_time', 'max_handling_time', 'return_policy_label',
    ],

    /*
    | The return policy label of a product the buyer cannot withdraw from (made to measure, a fabric sample; ProductType::
    | isWithdrawalExempt), so Merchant Center applies the "returns not accepted" policy of that label while every other product
    | keeps the account's default policy, as the JSON-LD of each page says (G3 audit, 16.12.2026; merchant-center.md §2).
    | The same label is created once in Merchant Center (Settings > Return policies). At most 50 characters.
    */
    'return_policy_labels' => ['withdrawal_exempt' => 'made_to_measure'],

    /*
    | Merchant API (products_v1), stage 2 (merchant-center.md §3.2). Only these hosts are ever called.
    */
    // Abbreviations that keep their capitals in a product title or description; other all-capital words are written normally (GMC-15).
    'uppercase_words' => ['PVC', 'LED', 'UV', 'USB', 'WPC', 'MDF', 'RAL', 'ABS', 'LCD'],

    'api' => [
        'base_url' => 'https://merchantapi.googleapis.com/products/v1',
        'token_url' => 'https://oauth2.googleapis.com/token',
        'scope' => 'https://www.googleapis.com/auth/content',
        'retry_milliseconds' => [500, 1500, 4500],
        'max_errors_kept' => 20,
        /*
        | An offer the API refused is tried again at every run for `immediate_attempts` runs, then after base_seconds, base_seconds * factor, ...
        | (exponential) up to max_seconds, until it is accepted, changed or leaves the feed. A changed offer is always tried at once (ADR-0692).
        */
        'offer_retry' => ['immediate_attempts' => 2, 'base_seconds' => 3600, 'factor' => 2, 'max_seconds' => 86400],
        // Seconds a call may take before it is given up (the token call is short, product calls may be slower).
        'token_timeout_seconds' => 15,
        'request_timeout_seconds' => 30,
    ],
];
