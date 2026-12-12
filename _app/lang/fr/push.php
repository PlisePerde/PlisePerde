<?php

declare(strict_types=1);

// Notifications of the store app (spec 092): a title and one line per message; the sender fills in :number and the other values.
return [
    'order_received' => ['title' => 'Commande reçue', 'body' => 'Votre commande :number a bien été reçue.'],
    'order_shipped' => ['title' => 'Votre commande est en route', 'body' => 'Votre commande :number a été expédiée.'],
    'order_cancelled' => ['title' => 'Commande annulée', 'body' => 'Votre commande :number a été annulée.'],
    'order_in_production' => ['title' => 'Votre commande est en fabrication', 'body' => 'Votre commande :number est maintenant en fabrication.'],
    'bank_transfer_instructions' => ['title' => 'Virement attendu', 'body' => 'Nous attendons un virement de :amount pour votre commande :number. Les détails figurent dans votre commande.'],
    'bank_transfer_expired' => ['title' => 'Délai de paiement dépassé', 'body' => 'Votre commande :number a été annulée car le délai de paiement est dépassé.'],
    'payment_failed' => ['title' => 'Paiement refusé', 'body' => 'Le paiement de votre commande :number n\'a pas pu être effectué. Vous pouvez réessayer.'],
    'delivery_date_changed' => ['title' => 'Date de livraison mise à jour', 'body' => 'La date de livraison de votre commande :number est désormais le :date.'],
    'return_status' => ['title' => 'Votre demande de retour', 'body' => 'Demande de retour pour la commande :number : :status.'],
];
