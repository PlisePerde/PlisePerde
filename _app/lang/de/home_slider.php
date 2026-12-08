<?php

declare(strict_types=1);

/*
| The home page slider (spec 065 D): the storefront words, the default slides and the editor fields.
*/

return [
    'label' => 'Highlights',
    'controls' => 'Steuerung der Folien',
    'default' => [
        'headline' => 'Maßgefertigt für jedes Fenster',
        'intro_text' => 'Sie nennen Breite und Höhe; Ihr Plissee wird genau nach Ihren Maßen gefertigt.',
    ],
    'admin' => [
        'block' => 'Slideshow',
        'autoplay' => 'Automatisch wechseln',
        'autoplay_help' => 'Wartet, solange jemand mit der Maus darüber fährt, die Folien berührt oder anhält. Bei reduzierter Bewegung wird nicht gewechselt.',
        'interval' => 'Dauer je Folie',
        'seconds' => 's',
        'slides' => 'Folien',
        'slides_help' => 'Höchstens :max Folien. Der Titel der ersten sichtbaren Folie ist die Seitenüberschrift. Im Titel wird {marka} als Ihr Slogan angezeigt, ohne Slogan als Ihr Markenname.',
        'add' => 'Folie hinzufügen',
        'enabled' => 'Auf der Website zeigen',
        'eyebrow' => 'Dachzeile',
        'title' => 'Titel',
        'text' => 'Text',
        'pictures' => 'Bilder',
        'desktop_image' => 'Bild für den Desktop',
        'desktop_image_help' => 'Empfohlenes Format 3:2 (zum Beispiel 1600 × 1067). Ohne Bild wird ein Rasterhintergrund gezeigt.',
        'mobile_image' => 'Bild für Mobilgeräte',
        'mobile_image_help' => 'Empfohlenes Format 1:1 (zum Beispiel 960 × 960). Ohne Eintrag wird das Desktopbild zugeschnitten.',
        'image_alt' => 'Alternativtext des Bildes',
        'image_alt_help' => 'Beschreiben Sie das Bild in dieser Sprache in einem Satz; Screenreader lesen ihn vor.',
        'buttons' => ['primary' => 'Erste Schaltfläche', 'secondary' => 'Zweite Schaltfläche'],
        'button_label' => 'Text der Schaltfläche',
        'button_url' => 'Ziel der Schaltfläche',
        'untitled' => 'Neue Folie',
        'off_label' => ':title (ausgeblendet)',
        'defaults_help' => 'Fehlt der gewählten Sprache eine Slideshow, wird sie oben eingefügt, die übrigen Standardabschnitte am Ende. Auf der Website ändert sich erst mit der Veröffentlichung etwas.',
        'upload' => [
            'title' => 'Bild hochladen',
            'file' => 'Bilddatei',
            'name' => 'Bildname',
            'name_help' => 'Ein Name, der das Bild beschreibt (zum Beispiel plissee-wohnzimmer). Er wird zum Dateinamen. Das Bild erscheint, sobald die kleineren Kopien erstellt sind.',
            'duplicate' => 'Dieses Bild war bereits in der Mediathek, der vorhandene Eintrag wurde gewählt: :file',
        ],
    ],
];
