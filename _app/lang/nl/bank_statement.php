<?php

declare(strict_types=1);

return [
    'title' => 'Banktransacties', 'model' => 'Banktransactie',
    'booked_on' => 'Boekdatum', 'amount' => 'Bedrag', 'description' => 'Omschrijving', 'payer' => 'Afzender', 'suggestion' => 'Voorgestelde bestelling',
    'statuses' => ['open' => 'Wachtend', 'matched' => 'Gekoppeld', 'dismissed' => 'Terzijde gelegd'],
    'strengths' => ['reference_amount' => 'bestelnummer en bedrag kloppen', 'reference' => 'bestelnummer klopt, bedrag wijkt af', 'amount' => 'alleen het bedrag klopt'],
    'import_help' => 'CSV- of Excel-export van de bank. De kopregel heeft deze kolommen nodig: :required. Optionele kolom: :optional. Afschrijvingen worden overgeslagen.',
    'approve' => 'Goedkeuren', 'approve_help' => 'De gekozen overschrijving wordt goedgekeurd met het bedrag en de datum van deze transactie. Is het bedrag lager dan de bestelling, dan niet; gebruik dan de overschrijvingscontrole.',
    'dismiss' => 'Terzijde leggen', 'dismiss_help' => 'De transactie wordt aan geen bestelling gekoppeld en verdwijnt uit de wachtlijst.',
    'approved' => 'Overschrijving goedgekeurd', 'dismissed' => 'Transactie terzijde gelegd', 'refused' => 'Er is niets gedaan: de gegevens zijn intussen gewijzigd of het bedrag is te laag.',
    'empty' => 'Geen wachtende banktransactie',
];
