<?php

declare(strict_types=1);

// Notifications of the store app (spec 092): a title and one line per message; the sender fills in :number and the other values.
return [
    'order_received' => ['title' => 'Bestelling ontvangen', 'body' => 'Uw bestelling :number is ontvangen.'],
    'order_shipped' => ['title' => 'Uw bestelling is onderweg', 'body' => 'Uw bestelling :number is verzonden.'],
    'order_cancelled' => ['title' => 'Bestelling geannuleerd', 'body' => 'Uw bestelling :number is geannuleerd.'],
    'order_in_production' => ['title' => 'Uw bestelling is in productie', 'body' => 'Uw bestelling :number is nu in productie.'],
    'bank_transfer_instructions' => ['title' => 'Overboeking verwacht', 'body' => 'Wij verwachten een overboeking van :amount voor uw bestelling :number. De details staan in uw bestelling.'],
    'bank_transfer_expired' => ['title' => 'Betaaltermijn verstreken', 'body' => 'Uw bestelling :number is geannuleerd omdat de betaaltermijn is verstreken.'],
    'payment_failed' => ['title' => 'Betaling mislukt', 'body' => 'De betaling voor uw bestelling :number kon niet worden afgeschreven. U kunt het opnieuw proberen.'],
    'delivery_date_changed' => ['title' => 'Leverdatum bijgewerkt', 'body' => 'De leverdatum van uw bestelling :number is nu :date.'],
    'return_status' => ['title' => 'Uw retouraanvraag', 'body' => 'Retouraanvraag voor bestelling :number: :status.'],
];
