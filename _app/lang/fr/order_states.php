<?php

declare(strict_types=1);

return [
    'title' => [
        'received' => 'Commande reçue',
        'payment_incomplete' => 'Paiement non finalisé',
        'awaiting_payment' => 'Commande reçue',
        'awaiting_cod' => 'Commande reçue',
        'preparing' => 'Votre commande est en préparation',
        'shipped' => 'Votre commande est en route',
        'delivered' => 'Votre commande a été livrée',
        'expired' => 'Commande expirée',
        'cancelled' => 'Commande annulée',
    ],
    'lead' => [
        'awaiting_cod' => 'Nous confirmons votre commande sous :hours heures ; elle est ensuite préparée et vous payez à la livraison. Aucun paiement n’est nécessaire maintenant. La confirmation vous parvient aussi par e-mail.',
        'payment_incomplete' => 'Votre paiement par carte n’a pas abouti, la commande n’est donc pas encore confirmée. Réessayez avec le bouton ci-dessous.',
        'expired' => 'Le paiement n’est pas arrivé à temps, la commande a donc été annulée automatiquement. Vous pouvez recommander avec les mêmes dimensions.',
    ],
    'reason' => [
        'cod_refused' => 'Le colis en paiement à la livraison n’a pas été accepté.',
        'customer_cancelled' => 'La commande a été annulée à votre demande.',
        'customer_request_approved' => 'Votre demande d’annulation a été acceptée.',
        'consent_withdrawn' => 'La commande a été annulée car un consentement obligatoire a été retiré.',
        'stock_issue' => 'La commande a été annulée car un article est indisponible.',
        'other' => 'Notre équipe a annulé la commande. Contactez-nous pour en savoir plus.',
    ],
    'retry' => 'Essayer une autre carte',
    'bank' => 'Demander un virement sur WhatsApp',
    'whatsapp' => 'Écrivez-nous sur WhatsApp',
    'link_expired' => 'Ce lien de commande a expiré. Demandez-en un nouveau avec votre numéro de commande et votre adresse e-mail.',
    'packages' => 'Contenu du colis',
];
