<?php

declare(strict_types=1);

/*
| AI content screen.
*/

return [
    'title' => 'AI-inhoud',
    'fields' => [
        'type' => 'Inhoudstype',
        'locale' => 'Taal',
        'target' => 'Doelrecord',
        'topic' => 'Onderwerp (wordt de titel)',
        'instruction' => 'Instructie',
        'instruction_help' => 'Vermeld geen klantnamen, e-mailadressen, telefoonnummers of bestelgegevens; ze worden nooit verstuurd en het verzoek wordt geweigerd.',
    ],
    'types' => [
        'product_description' => 'Productbeschrijving',
        'category_text' => 'Categorietekst',
        'faq' => 'Veelgestelde vragen (conceptpagina)',
        'guide' => 'Gids (conceptpagina)',
        'blog_draft' => 'Blogbericht (concept)',
        'legal_draft' => 'Juridische tekst (conceptversie)',
        'alt_text' => 'Alternatieve beeldtekst',
    ],
    'generate' => 'Genereren',
    'apply' => 'Toepassen',
    'apply_confirm' => 'De tekst wordt altijd als concept opgeslagen; hij verschijnt pas in de winkel na controle en goedkeuring.',
    'preview' => 'Voorbeeld',
    'preview_help' => 'U kunt de tekst bewerken. Er verandert niets totdat u op Toepassen drukt.',
    'facts_heading' => 'Cataloguswaarden',
    'conflicts_heading' => 'Uitspraken die de catalogus tegenspreken (Toepassen blijft uit tot dit is hersteld)',
    'notes_heading' => 'Waarden die niet met de catalogus te controleren zijn',
    'kinds' => [
        'price' => 'Een prijs mag niet worden genoemd',
        'max_size' => 'Maximale maat komt niet overeen met de catalogus',
        'min_size' => 'Minimale maat komt niet overeen met de catalogus',
        'size' => 'Maatwaarde',
        'duration' => 'Tijdsduur niet in de catalogus',
        'writing' => 'Taalcontrole',
        'truncated' => 'Antwoord afgekapt op de lengtegrens',
    ],
    'legal_warning' => 'Zonder juridische goedkeuring mag dit niet worden gepubliceerd.',
    'not_configured' => 'De AI-aanbieder is niet ingesteld. Vul aanbieder, model en sleutel in bij de integratie-instellingen.',
    'generated' => 'Tekst gegenereerd. Controleer het voorbeeld.',
    'applied_in_place' => 'Concept opgeslagen. Het vervangt de beschrijving zodra u het goedkeurt op het taaltabblad van het product- of categorieformulier.',
    'applied_draft' => 'Concept aangemaakt. Controleer het voor publicatie.',
    'errors' => [
        'limit_reached' => 'U hebt uw limiet voor generaties bereikt; probeer het later opnieuw.',
        'already_running' => 'Een van uw generaties loopt nog; wacht tot die klaar is.',
        'not_configured' => 'De AI-aanbieder is niet ingesteld.',
        'personal_data' => 'De instructie bevat persoonsgegevens; er is niets verstuurd.',
        'provider_failed' => 'De AI-aanbieder is niet bereikbaar.',
        'empty_answer' => 'De aanbieder gaf een leeg antwoord.',
        'target_missing' => 'Het doelrecord is niet gevonden.',
        'translation_missing' => 'Geen record in deze taal; vul eerst de naam in.',
        'conflict' => 'De tekst spreekt de catalogus tegen; corrigeer dit.',
        'already_applied' => 'Deze generatie is al toegepast.',
        'topic_required' => 'Een onderwerp is verplicht.',
        'forbidden' => 'U mag niet naar dit doel schrijven.',
    ],
];
