<?php

declare(strict_types=1);

return [
    'api' => [
        'title' => 'Merchant API',
        'summary' => 'Laatste overdracht :time — :sent verstuurd, :removed verwijderd, :failed mislukt',
        'errors' => 'Mislukte producten',
    ],
    'og_media' => 'Deelafbeelding (Open Graph)',
    'og_media_hint' => 'Kies een afbeelding uit de mediabibliotheek; zonder keuze wordt de algemene standaardafbeelding gebruikt.',
    'schema_override' => 'JSON-LD-fragment (geavanceerd)',
    'schema_override_hint' => 'Eén schema.org-object dat aan de graaf met gestructureerde gegevens van de pagina wordt toegevoegd. ‘@type’ is verplicht; schrijf geen ‘@context’.',
    'canonical_invalid' => 'Het canonieke adres moet een geldige URL zijn die met http:// of https:// begint.',
    'schema_errors' => [
        'too_long' => 'Het JSON-LD-fragment is te lang.',
        'invalid_json' => 'Dit is geen geldige JSON.',
        'not_an_object' => 'Het fragment moet één JSON-object zijn.',
        'type_not_allowed' => 'Dit "@type" is niet toegestaan (toegestaan: Product, CollectionPage, BlogPosting, WebPage, FAQPage, ContactPage).',
        'missing_type' => 'Het veld ‘@type’ is verplicht.',
        'context_not_allowed' => 'Schrijf geen ‘@context’; de pagina voegt een eigen context toe.',
    ],
    'signal_conflict' => 'Let op: deze signalen staan aan terwijl alle bijbehorende bots uit staan: :signals',
    'google_category' => 'Google-productcategorie',
    'google_category_hint' => 'Item uit de Google-producttaxonomie voor Merchant Center; zonder waarde wordt de bovenliggende categorie gebruikt.',
    'states' => [
        'ready' => 'Gereed',
        'not_generated' => 'Nog niet aangemaakt',
        'zone_inactive' => 'Zone staat uit',
        'currency_mismatch' => 'De valuta van de zone komt niet overeen met de feed',
    ],
];
