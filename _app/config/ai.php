<?php

declare(strict_types=1);

use App\Services\Ai\AnthropicAiProvider;
use App\Services\Ai\FakeAiProvider;

return [
    // Driver name (the `integrations.ai_provider` setting) => driver class. The real driver needs an account and its key (Q-16).
    'providers' => [
        'fake' => FakeAiProvider::class,
        'anthropic' => AnthropicAiProvider::class,
    ],

    // Claude Messages API. The model of `integrations.ai_model` wins over the default; `fallback_models` accept server-side fallbacks.
    'anthropic' => [
        'endpoint' => 'https://api.anthropic.com/v1/messages',
        // A read of the model list: it answers whether the key is accepted and spends no tokens (the connection test).
        'models_endpoint' => 'https://api.anthropic.com/v1/models',
        'api_version' => '2026-10-21',
        'default_model' => 'claude-opus-5-5',
        'max_tokens' => 16000,
        'timeout_seconds' => 120,
        'check_timeout_seconds' => 10,
        'fallback_beta' => 'server-side-fallback-2026-07-01',
        'fallback_models' => ['claude-opus-5-5', 'claude-opus-5', 'claude-fable-5-1', 'claude-fable-5-2'],
    ],

    // How many texts one person may ask for; a refused request never reaches the provider.
    'limits' => [
        'per_hour' => 30,
        'per_day' => 150,
        // How far back the token totals on the screen look (BM-03).
        'usage_window_days' => 30,
    ],

    'max_instruction_chars' => 1000,
    'max_topic_chars' => 150,
    'max_output_chars' => 20000,

    // Standing rules put in front of every request (ICR-58): Turkish writing rules (turkish-writing.md) and the language variant
    // and form of address of a translation (translation.md sections 3 and 4).
    'style_rules' => [
        'tr' => 'Türkçe yazım kurallarına eksiksiz uy: i/İ ve ı/I ayrımı; siz hitabı; "de/da" ve "ki" bağlaçları ayrı, ek olanlar bitişik; soru eki "mi" ayrı; özel adlara gelen ekler kesme işaretiyle; sayı ve birim arasında boşluk ("120 cm", "%20"), ondalıkta virgül; başlıklarda her sözcüğün ilk harfi büyük (bağlaçlar küçük); büyük harf dönüşümünde i-İ korunur; abartılı ve kanıtsız üstünlük sözleri yazma; tutarlı terimler (plise, honeycomb, düet).',
        'en' => 'Write natural American English (en-US). Address the reader as "you". Use American spelling and vocabulary (color, cart, ZIP code).',
        'de' => 'Write natural German as used in Germany (de-DE), formal address (Sie). Use ß; no gender markers.',
        'fr' => 'Write natural French as used in France (fr-FR), formal address (vous). Put a narrow no-break space before : ; ! ? and % and use « » quotes.',
        'nl' => 'Write natural Dutch as used in the Netherlands (nl-NL), formal address (u). No Flemish words.',
    ],

    // The shop's terms per language (docs/00-product/glossary.md): "Turkish term => term to use".
    'glossary' => [
        'tr' => ['ışık geçirgenliği', 'tül', 'yarı karartma', 'tam karartma', 'montaj şekli', 'profil rengi', 'ölçüye özel', 'en', 'boy'],
        'en' => ['pleated blind', 'honeycomb blind', 'light transmission', 'sheer', 'light filtering', 'blackout', 'mounting type', 'rail color', 'made-to-measure', 'width', 'height', 'ZIP code'],
        'de' => ['Plissee', 'Wabenplissee', 'Lichtdurchlässigkeit', 'transparent', 'abdunkelnd', 'verdunkelnd', 'Montageart', 'Profilfarbe', 'Maßanfertigung', 'Breite', 'Höhe'],
        'fr' => ['store plissé', 'store plissé alvéolaire', 'opacité', 'transparent', 'tamisant', 'occultant', 'type de fixation', 'couleur du profilé', 'produit sur mesure', 'largeur', 'hauteur'],
        'nl' => ['plisségordijn', 'duo plissé', 'lichtdoorlatendheid', 'transparant', 'semi-verduisterend', 'verduisterend', 'montagewijze', 'profielkleur', 'op maat', 'breedte', 'hoogte'],
    ],

    // Rules every request carries, whatever the language (translation.md sections 10.2 and 11).
    'standing_rules' => 'Yalnızca verilen bilgileri kullan; fiyat, indirim, stok, süre veya verilmemiş bir ölçü ve ürün özelliği yazma. Kişisel veri isteme. SKU, sipariş numarası, public_id, kupon ve bayi kodu, IBAN, marka, kumaş koleksiyonu ve platform adlarını çevirme veya değiştirme. :name biçimindeki yer tutucuları ve HTML etiketlerini aynen koru. Yalnızca metni döndür.',

    // Longest answer asked for per content type, in characters.
    'length_limits' => ['product_description' => 2000, 'category_text' => 1500, 'faq' => 6000, 'guide' => 8000, 'blog_draft' => 12000, 'legal_draft' => 20000, 'alt_text' => 125],

    // Mechanical points of the Turkish writing checklist (turkish-writing.md TRK-22, TRK-23, TRK-24, TRK-28, Section 13.2), matched
    // on Turkish lower case; every hit is shown as a note before approval.
    'turkish_writing_patterns' => [
        '/\p{Extended_Pictographic}/u',
        '/!!+|\.\.\./u',
        '/(?<!\p{L})(?:vb|vs)\./u',
        '/(?<!\p{L})(?:sen|senin|sana|seni|sende|senden)(?!\p{L})/u',
        '/(?<!\p{L})(?:muhteşem|inanılmaz|herşey|birşey|yada|şirket|parola|pilise|genişlik|yükseklik)(?!\p{L})/u',
        '/\d\s?%/u',
        // Checklist 3, 5, 6, 7, 11: split compounds, an apostrophe on a common noun, a date that is not DD.MM.YYYY, a comma before
        // "ve" or "veya", a dotted abbreviation, a unit stuck to its number and a hyphen where an en dash belongs in a range.
        '/(?<!\p{L})(?:hiç bir|bir kaç|her sey|bir sey)(?!\p{L})/u',
        '/(?<!\p{L})(?:kargo|montaj|perde|sipariş|ürün|kumaş|fiyat|ölçü)[\'’]\p{L}+/u',
        '/(?<!\d)(?:\d{4}-\d{2}-\d{2}|\d{1,2}\/\d{1,2}\/\d{4})(?!\d)/u',
        '/,\s?(?:ve|veya)(?!\p{L})/u',
        '/(?<!\p{L})(?:k\.d\.v\.|k\.v\.k\.k\.|i\.y\.s\.)/u',
        '/\d(?:cm|mm|kg|m2|m²)(?!\p{L})/u',
        '/\d\s?-\s?\d+\s?(?:iş günü|gün|saat|cm|mm)/u',
    ],

    // Points of the checklist that depend on the case of the text, matched on the text as written: a sentence that starts in lower case.
    'turkish_writing_case_patterns' => [
        '/[.?!…]\s+\p{Ll}\p{L}*/u',
    ],

    // What the instruction may not contain: personal data is never sent to a provider (AI-32, KVG-27).
    'personal_data_patterns' => [
        // A door or flat number, or a street word followed by a number: an address, never product text.
        'address_number' => '/\b(?:no|daire|kat)\s*[:.]\s*\d+/iu',
        'street' => '/\b(?:mahallesi|mah\.|sokağı|sokak|sok\.|sk\.|caddesi|cad\.)\s*[\p{L}\s.]{0,30}\d+/iu',
        'email' => '/[\p{L}\p{N}._%+-]+@[\p{L}\p{N}.-]+\.\p{L}{2,}/u',
        'phone' => '/(?<!\d)(?:\+\d{1,3}[\s.-]?\d[\d\s.-]{7,}\d|0?\(?5\d{2}\)?[\s.-]?\d{3}[\s.-]?\d{2}[\s.-]?\d{2})(?!\d)/',
        // A street or neighbourhood word together with a door number: a postal address pasted into the instruction.
        'postal_address' => '/(?<!\p{L})(?:mah(?:\.|alle(?:si)?)|sok(?:\.|a[kğ]ı?)|sk\.|cad(?:\.|de(?:si)?)|bulv(?:\.|arı?)).{0,60}?(?<!\p{L})no\s*[:.]\s*\d/iu',
        'national_id' => '/(?<!\d)\d{11}(?!\d)/',
        'iban' => '/\b[A-Z]{2}\d{2}(?:\s?[A-Z0-9]{4}){3,7}\b/i',
        // The current shape PREFIX-YEAR-SEQUENCE (PP-2026-105458, separators optional) and the legacy 8-character code (RKN9VJGH); see OrderNumberFormat.
        'order_number' => '/\b[A-Z0-9]{2,6}[-\s._]?20\d{2}[-\s._]?\d{1,12}\b/i',
        'legacy_order_number' => '/\b(?=[2-9A-HJ-NP-Z]*\d)[2-9A-HJ-NP-Z]{8}\b/',
    ],

    // Words of a size claim ("at most 300 cm") and of a price figure ("10 euro") the conflict check (ICR-64) knows, for every language
    // a text can be written in. A language missing here is not checked, so a new language adds its words.
    'conflict_words' => [
        'max' => ['en fazla', 'en çok', 'maksimum', 'max', 'at most', 'up to', 'maximum', 'höchstens', 'maximal', 'bis zu', 'au maximum', 'jusqu\'à', 'maximaal', 'ten hoogste', 'tot'],
        'min' => ['en az', 'minimum', 'min', 'at least', 'mindestens', 'minimal', 'au moins', 'minimaal', 'ten minste', 'minstens'],
        'currencies' => ['₺', '€', '$', '£', 'TL', 'TRY', 'EUR', 'USD', 'GBP', 'euros?', 'liras?', 'dollars?', 'dolar', 'pounds?', 'livres?', 'lire'],
    ],
];
