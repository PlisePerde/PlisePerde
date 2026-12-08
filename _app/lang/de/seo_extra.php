<?php

declare(strict_types=1);

return [
    'api' => [
        'title' => 'Merchant API',
        'summary' => 'Letzte Übergabe :time – :sent gesendet, :removed entfernt, :failed fehlgeschlagen',
        'errors' => 'Fehlgeschlagene Produkte',
    ],
    'og_media' => 'Vorschaubild (Open Graph)',
    'og_media_hint' => 'Wählen Sie ein Bild aus der Medienbibliothek; ohne Auswahl gilt das allgemeine Standardbild.',
    'schema_override' => 'JSON-LD-Fragment (erweitert)',
    'schema_override_hint' => 'Ein schema.org-Objekt, das dem Graphen der strukturierten Daten der Seite hinzugefügt wird. „@type“ ist Pflicht, „@context“ nicht angeben.',
    'canonical_invalid' => 'Die Canonical-Adresse muss eine gültige URL sein, die mit http:// oder https:// beginnt.',
    'schema_errors' => [
        'too_long' => 'Das JSON-LD-Fragment ist zu lang.',
        'invalid_json' => 'Das ist kein gültiges JSON.',
        'not_an_object' => 'Das Fragment muss ein einzelnes JSON-Objekt sein.',
        'type_not_allowed' => 'Dieser "@type" ist nicht erlaubt (erlaubt: Product, CollectionPage, BlogPosting, WebPage, FAQPage, ContactPage).',
        'missing_type' => 'Das Feld „@type“ ist erforderlich.',
        'context_not_allowed' => '„@context“ nicht angeben; die Seite fügt ihren eigenen Kontext hinzu.',
    ],
    'signal_conflict' => 'Achtung: Diese Signale sind aktiv, obwohl alle zugehörigen Bots abgeschaltet sind: :signals',
    'google_category' => 'Google-Produktkategorie',
    'google_category_hint' => 'Eintrag der Google-Produkttaxonomie für das Merchant Center; ohne Angabe gilt die übergeordnete Kategorie.',
    'states' => [
        'ready' => 'Bereit',
        'not_generated' => 'Noch nicht erzeugt',
        'zone_inactive' => 'Zone ist aus',
        'currency_mismatch' => 'Die Währung der Zone passt nicht zum Feed',
    ],
];
