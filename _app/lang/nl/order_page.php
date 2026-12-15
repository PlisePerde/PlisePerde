<?php

declare(strict_types=1);

// The order page in every state and the checkout note for a cart that changed.
return [
    'derived' => [
        'partially_shipped' => 'Deels verzonden',
        'refunded' => 'Terugbetaald',
        'partially_refunded' => 'Deels terugbetaald',
        'refund_pending' => 'Terugbetaling in behandeling',
        'deposit_received' => 'Aanbetaling ontvangen',
        'payment_expired' => 'Verlopen',
    ],
    'payment_state' => [
        'awaiting' => 'Wacht op betaling',
        'on_delivery' => 'Betalen bij levering',
        'received' => 'Betaling ontvangen',
        'failed' => 'Betaling mislukt',
        'checking' => 'Betaling wordt gecontroleerd',
        'refunded' => 'Terugbetaald',
        'partially_refunded' => 'Deels terugbetaald',
    ],
    'failures' => [
        'declined' => 'Uw betaling is niet goedgekeurd. Controleer uw kaartgegevens en probeer het opnieuw, gebruik een andere kaart of betaal via bankoverschrijving.',
        'session_lost' => 'Het betaalformulier is gesloten voordat het klaar was. U kunt de betaling opnieuw starten.',
        'not_found_at_provider' => 'De betaalprovider heeft geen betaling geregistreerd. U kunt de betaling opnieuw starten.',
        'amount_mismatch' => 'Het geïncasseerde bedrag kwam niet overeen met het bestelbedrag; het wordt terugbetaald.',
    ],
    'checking' => 'Uw betaling wordt gecontroleerd. Betaal niet opnieuw totdat het resultaat duidelijk is; u ziet het op deze pagina en per e-mail.',
    'cancel_reason_label' => 'Reden van annulering',
    'cancel_reasons' => [
        'payment_expired' => 'De betaaltermijn is verlopen',
        'customer_cancelled' => 'U hebt de bestelling geannuleerd',
        'customer_edit' => 'U hebt de bestelling geannuleerd om die te wijzigen',
        'customer_request_approved' => 'Uw annuleringsverzoek is goedgekeurd',
        'cod_refused' => 'De levering is niet aangenomen',
        'consent_withdrawn' => 'De toestemming is ingetrokken',
        'shop' => 'Door de winkel geannuleerd',
    ],
    'refund' => ':amount terugbetaald (:date)',
    'production' => 'Voorbereidingsstappen',
    'card' => [
        'pending' => 'De betaling is niet afgerond.',
    ],
    'countdown' => [
        'label' => 'Resterende tijd',
        'expired' => 'De tijd is verstreken',
    ],
    'transfer' => [
        'amount' => 'Bedrag',
        'reference' => 'Betalingskenmerk voor de omschrijving',
        'copy' => 'Kopiëren',
        'copied' => 'Gekopieerd',
        'whatsapp' => 'Betaalbewijs via WhatsApp sturen',
        'title' => 'Overboekingsgegevens',
        'amount_due' => 'Te betalen bedrag',
        'whatsapp_message' => 'Hierbij het betaalbewijs van mijn bestelling :number.',
    ],
    'last_movement' => 'Laatste update: :date',
    'after_sales' => 'Voor een retour of serviceverzoek gebruikt u de contactmogelijkheden hieronder of maakt u een verzoek aan in uw account.',
    'reorder_title' => 'Opnieuw Bestellen',
    'reorder_unavailable' => ':name is niet meer te koop.',
    'summary' => [
        'title' => 'Besteloverzicht',
        'date' => 'Besteldatum',
        'quantity' => 'Aantal: :count',
        'contact' => 'Contact opnemen',
        'payment_methods' => [
            'card' => 'Debet- of creditcard',
            'bank_transfer' => 'Bankoverschrijving',
            'cash_on_delivery' => 'Betalen bij levering',
        ],
        'totals' => [
            'subtotal' => 'Subtotaal',
            'discount' => 'Korting',
            'shipping' => 'Verzendkosten',
            'cash_on_delivery_fee' => 'Rembourskosten',
            'tax' => 'Inclusief btw',
            'total' => 'Totaal',
        ],
        'addresses' => [
            'shipping' => 'Afleveradres',
            'billing' => 'Factuuradres',
            'shipping_billing' => 'Aflever- en factuuradres',
        ],
    ],
    'delivered_on' => 'Geleverd op :date',
    'checkout' => [
        'cod_products' => 'Voor sommige artikelen in uw winkelwagen is betalen bij levering niet mogelijk.',
        'payment_region' => 'Deze betaalmethode wordt in uw regio niet aangeboden. Kies een andere.',
    ],
];
