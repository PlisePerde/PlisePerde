<?php

declare(strict_types=1);

return [
    'order_shipped' => ':brand: uw bestelling :number is verzonden. Volg uw zending: :link',
    'order_delivered' => ':brand: uw bestelling :number is bezorgd. Bedankt voor uw vertrouwen.',
    'bank_transfer_reminder' => ':brand: wij wachten nog op uw overschrijving van :amount voor bestelling :number. IBAN: :iban. Betaal vóór :due. Vermeld het bestelnummer in de omschrijving.',
    'appointment_reminder' => ':brand: uw afspraak is op :when. Tot dan.',
    'abandoned_cart' => ':brand: Uw winkelwagen wacht op u: :link Afmelden: :stop',
    'abandoned_cart_code' => ':brand: Uw winkelwagen wacht op u, uw kortingscode van :value: :code (geldig tot :until, eenmalig): :link Afmelden: :stop',
    'order_received' => ':brand: we hebben uw bestelling :number ontvangen. Volgen: :link',
    'payment_link' => ':brand: u kunt bestelling :number hier met uw kaart betalen: :link',
    'order_cancelled' => ':brand: uw bestelling :number is geannuleerd. Details: :link',
    'bank_transfer_instructions' => ':brand: maak :amount over voor bestelling :number. IBAN: :iban. Vermeld het bestelnummer als kenmerk.',
    'bank_transfer_expired' => ':brand: bestelling :number is geannuleerd omdat de betaaltermijn is verlopen. Details: :link',
    'appointment_status' => ':brand: uw afspraak is :status. Datum: :when',
    'appointment_states' => ['confirmed' => 'bevestigd', 'rescheduled' => 'verplaatst', 'cancelled' => 'geannuleerd'],
    'order_in_production' => ':brand: uw bestelling :number is nu in productie. Details: :link',
    'payment_failed' => ':brand: de betaling voor uw bestelling :number is niet gelukt. Probeer het opnieuw: :link',
    'delivery_date_changed' => ':brand: de bezorgdatum van uw bestelling :number is nu :date. Details: :link',
    'return_status' => ':brand: uw retouraanvraag voor bestelling :number: :status. Details: :link',
    'return_states' => ['requested' => 'ontvangen', 'info_requested' => 'meer informatie nodig', 'approved' => 'goedgekeurd', 'awaiting_shipment' => 'wij wachten op uw pakket', 'received' => 'uw pakket is bij ons aangekomen', 'rejected' => 'afgewezen', 'exchanged' => 'omruiling afgerond', 'cancelled_by_customer' => 'geannuleerd'],
];
