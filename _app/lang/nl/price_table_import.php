<?php

declare(strict_types=1);

return [
    'file' => 'Excel- of CSV-bestand',
    'file_hint' => 'Lijst (breedte_mm, hoogte_mm, bedrag) of raster (breedtes in de eerste rij, hoogtes in de eerste kolom). Als een bestand wordt geüpload, wordt het plakveld hieronder niet gebruikt.',
    'template' => 'Sjabloon downloaden',
    'previous' => 'Geldend bedrag',
    'change' => 'Wijziging',
    'changes' => [
        'new' => 'Nieuw',
        'up' => 'Verhoging',
        'down' => 'Verlaging',
        'same' => 'Gelijk',
    ],
    'queued' => ':file staat in de wachtrij. U krijgt een melding zodra het concept klaar is.',
    'imported' => 'Van :file is een conceptprijstabel gemaakt.',
    'rejected_file' => ':file kon niet worden geïmporteerd.',
    'reading' => 'Het bestand wordt gelezen. Het voorbeeld verschijnt hier zodra het klaar is.',
    'diff_summary' => 'Vergeleken met de geldende versie: :changed cellen wijzigen, :added zijn nieuw, :removed vervallen.',
    'problems' => [
        'missing_cell' => 'Ontbrekende cel: :width × :height mm',
        'descending_step' => 'De stappen moeten alleen oplopend worden ingevuld',
        'does_not_cover' => 'De tabel dekt de grootste maat van het gepubliceerde product niet',
        'unreadable_file' => 'Het bestand kon niet worden gelezen; alleen .xlsx of .csv wordt geaccepteerd.',
        'failed' => 'Het bestand kon niet op tijd worden gelezen. Upload een kleiner bestand.',
        'too_many_rows' => 'Het bestand bevat meer rijen dan de toegestane limiet.',
    ],
];
