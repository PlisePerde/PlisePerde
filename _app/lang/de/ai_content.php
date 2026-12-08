<?php

declare(strict_types=1);

/*
| AI content screen.
*/

return [
    'title' => 'KI-Inhalte',
    'fields' => [
        'type' => 'Inhaltstyp',
        'locale' => 'Sprache',
        'target' => 'Zieldatensatz',
        'topic' => 'Thema (wird zum Titel)',
        'instruction' => 'Anweisung',
        'instruction_help' => 'Keine Kundennamen, E-Mail-Adressen, Telefonnummern oder Bestelldaten eintragen; sie werden nie gesendet und die Anfrage wird abgelehnt.',
    ],
    'types' => [
        'product_description' => 'Produktbeschreibung',
        'category_text' => 'Kategorietext',
        'faq' => 'FAQ (Entwurfsseite)',
        'guide' => 'Ratgeber (Entwurfsseite)',
        'blog_draft' => 'Blogbeitrag (Entwurf)',
        'legal_draft' => 'Rechtstext (Entwurfsversion)',
        'alt_text' => 'Bild-Alternativtext',
    ],
    'generate' => 'Erzeugen',
    'apply' => 'Übernehmen',
    'apply_confirm' => 'Der Text wird immer als Entwurf gespeichert; im Shop erscheint er erst nach Prüfung und Freigabe.',
    'preview' => 'Vorschau',
    'preview_help' => 'Sie können den Text bearbeiten. Erst mit „Übernehmen“ ändert sich ein Feld.',
    'facts_heading' => 'Katalogwerte',
    'conflicts_heading' => 'Aussagen, die dem Katalog widersprechen („Übernehmen“ bleibt gesperrt)',
    'notes_heading' => 'Werte, die sich nicht mit dem Katalog prüfen ließen',
    'kinds' => [
        'price' => 'Ein Preis darf nicht genannt werden',
        'max_size' => 'Maximalmaß passt nicht zum Katalog',
        'min_size' => 'Mindestmaß passt nicht zum Katalog',
        'size' => 'Maßangabe',
        'duration' => 'Zeitangabe nicht im Katalog',
        'writing' => 'Sprachprüfung',
        'truncated' => 'Antwort an der Längengrenze gekürzt',
    ],
    'legal_warning' => 'Ohne juristische Freigabe darf der Text nicht veröffentlicht werden.',
    'not_configured' => 'Der KI-Anbieter ist nicht eingerichtet. Anbieter, Modell und Schlüssel in den Integrationseinstellungen eintragen.',
    'generated' => 'Text erzeugt. Bitte die Vorschau prüfen.',
    'applied_in_place' => 'Entwurf gespeichert. Er ersetzt die Beschreibung, sobald Sie ihn im Sprachreiter des Produkt- oder Kategorieformulars freigeben.',
    'applied_draft' => 'Entwurf angelegt. Vor der Veröffentlichung prüfen.',
    'errors' => [
        'limit_reached' => 'Ihr Limit für Generierungen ist erreicht; versuchen Sie es später erneut.',
        'already_running' => 'Eine Ihrer Generierungen läuft noch; warten Sie, bis sie abgeschlossen ist.',
        'not_configured' => 'Der KI-Anbieter ist nicht eingerichtet.',
        'personal_data' => 'Die Anweisung enthält personenbezogene Daten; es wurde nichts gesendet.',
        'provider_failed' => 'Der KI-Anbieter ist nicht erreichbar.',
        'empty_answer' => 'Der Anbieter hat eine leere Antwort geliefert.',
        'target_missing' => 'Der Zieldatensatz wurde nicht gefunden.',
        'translation_missing' => 'In dieser Sprache gibt es keinen Eintrag; zuerst den Namen eingeben.',
        'conflict' => 'Der Text widerspricht dem Katalog; bitte korrigieren.',
        'already_applied' => 'Diese Erzeugung wurde bereits übernommen.',
        'topic_required' => 'Ein Thema ist erforderlich.',
        'forbidden' => 'Sie dürfen dieses Ziel nicht beschreiben.',
    ],
];
