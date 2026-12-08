<?php

declare(strict_types=1);

return [
    'order_shipped' => ':brand : votre commande :number a été expédiée. Suivi : :link',
    'order_delivered' => ':brand : votre commande :number a été livrée. Merci de votre confiance.',
    'bank_transfer_reminder' => ':brand : nous attendons toujours votre virement de :amount pour la commande :number. IBAN : :iban. À régler avant le :due. Indiquez le numéro de commande en référence.',
    'appointment_reminder' => ':brand : votre rendez-vous a lieu le :when. À bientôt.',
    'abandoned_cart' => ':brand : votre panier vous attend : :link Désabonnement : :stop',
    'abandoned_cart_code' => ':brand : votre panier vous attend, votre code promo de :value : :code (valable jusqu’au :until, usage unique) : :link Désabonnement : :stop',
    'order_received' => ':brand : nous avons reçu votre commande :number. Suivi : :link',
    'payment_link' => ':brand : vous pouvez régler la commande :number par carte ici : :link',
    'order_cancelled' => ':brand : votre commande :number a été annulée. Détails : :link',
    'bank_transfer_instructions' => ':brand : veuillez virer :amount pour la commande :number. IBAN : :iban. Indiquez le numéro de commande en référence.',
    'bank_transfer_expired' => ':brand : la commande :number a été annulée car le délai de paiement est dépassé. Détails : :link',
    'appointment_status' => ':brand : votre rendez-vous est :status. Date : :when',
    'appointment_states' => ['confirmed' => 'confirmé', 'rescheduled' => 'déplacé', 'cancelled' => 'annulé'],
    'order_in_production' => ':brand : votre commande :number est maintenant en production. Détails : :link',
    'payment_failed' => ':brand : le paiement de votre commande :number n’a pas pu être effectué. Réessayer : :link',
    'delivery_date_changed' => ':brand : la date de livraison de votre commande :number est désormais le :date. Détails : :link',
    'return_status' => ':brand : votre demande de retour pour la commande :number : :status. Détails : :link',
    'return_states' => ['requested' => 'reçue', 'info_requested' => 'informations complémentaires requises', 'approved' => 'acceptée', 'awaiting_shipment' => 'nous attendons votre colis', 'received' => 'votre colis est arrivé', 'rejected' => 'refusée', 'exchanged' => 'échange terminé', 'cancelled_by_customer' => 'annulée'],
];
