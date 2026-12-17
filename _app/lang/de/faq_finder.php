<?php

declare(strict_types=1);

return [
    'intro' => 'Ein Feld durchsucht alle Fragen und Antworten der Website: Seiten, Ratgeber, Kategorien und Produkte.',
    'count' => '{1} :count Frage|[0,*] :count Fragen',
    'search' => [
        'label' => 'Fragen durchsuchen',
        'placeholder' => 'Zum Beispiel: Montage, Maß, Lieferzeit',
        'found' => '{0} Keine passende Antwort.|{1} :count Antwort gefunden.|[2,*] :count Antworten gefunden.',
        'source' => 'Beantwortet auf:',
    ],
    'ask' => [
        'title' => 'Keine Antwort gefunden?',
        'text' => 'Die Frage geht an das Team; die Antwort kommt an die angegebene E-Mail-Adresse.',
        'button' => 'Frage stellen',
    ],
    'empty' => [
        'title' => 'Keine Antwort passt zu dieser Suche',
        'text' => 'Die Frage an das Team zu senden dauert eine Minute. Die Antwort geht an die angegebene E-Mail-Adresse.',
    ],
    'form' => [
        'title' => 'Frage senden',
        'text' => 'Die Antwort kommt per E-Mail. Name und Adresse erscheinen nie auf der Website.',
        'question' => 'Frage',
        'name' => 'Vor- und Nachname',
        'email' => 'E-Mail',
        'email_hint' => 'Nur für den Versand der Antwort.',
        'submit' => 'Frage senden',
        'cancel' => 'Abbrechen',
        'sent' => 'Die Frage ist beim Team angekommen. Die Antwort geht an die angegebene E-Mail-Adresse.',
        'too_many' => 'Zu viele Fragen in kurzer Zeit. Bitte versuchen Sie es etwas später erneut.',
    ],
];
