<?php

declare(strict_types=1);

// The order page in every state and the checkout note for a cart that changed.
return [
    'derived' => [
        'partially_shipped' => 'Expédiée en partie',
        'refunded' => 'Remboursée',
        'partially_refunded' => 'Remboursée en partie',
        'refund_pending' => 'Remboursement en attente',
        'deposit_received' => 'Acompte reçu',
        'payment_expired' => 'Expirée',
    ],
    'payment_state' => [
        'awaiting' => 'Paiement en attente',
        'on_delivery' => 'Paiement à la livraison',
        'received' => 'Paiement reçu',
        'failed' => 'Paiement échoué',
        'checking' => 'Paiement en cours de vérification',
        'refunded' => 'Remboursé',
        'partially_refunded' => 'Remboursé en partie',
    ],
    'failures' => [
        'declined' => 'Votre paiement n’a pas été accepté. Vérifiez les données de votre carte et réessayez, utilisez une autre carte ou payez par virement.',
        'session_lost' => 'Le formulaire de paiement a été fermé avant la fin. Vous pouvez relancer le paiement.',
        'not_found_at_provider' => 'Le prestataire de paiement n’a enregistré aucun paiement. Vous pouvez relancer le paiement.',
        'amount_mismatch' => 'Le montant débité ne correspond pas au total de la commande ; il sera remboursé.',
    ],
    'checking' => 'Votre paiement est en cours de vérification. Ne payez pas de nouveau avant d’en connaître le résultat ; il s’affichera sur cette page et vous sera envoyé par e-mail.',
    'cancel_reason_label' => 'Motif de l’annulation',
    'cancel_reasons' => [
        'payment_expired' => 'Le délai de paiement a expiré',
        'customer_cancelled' => 'Vous avez annulé la commande',
        'customer_edit' => 'Vous avez annulé la commande pour la modifier',
        'customer_request_approved' => 'Votre demande d’annulation a été acceptée',
        'cod_refused' => 'La livraison n’a pas été acceptée',
        'consent_withdrawn' => 'Le consentement a été retiré',
        'shop' => 'Annulée par la boutique',
    ],
    'refund' => ':amount remboursé (:date)',
    'production' => 'Étapes de préparation',
    'card' => [
        'pending' => 'Le paiement n’est pas terminé.',
    ],
    'countdown' => [
        'label' => 'Temps restant',
        'expired' => 'Le délai est écoulé',
    ],
    'transfer' => [
        'amount' => 'Montant',
        'reference' => 'Référence à indiquer dans le libellé',
        'copy' => 'Copier',
        'copied' => 'Copié',
        'whatsapp' => 'Envoyer le justificatif par WhatsApp',
        'title' => 'Coordonnées du virement',
        'amount_due' => 'Montant à payer',
        'whatsapp_message' => 'Voici le justificatif de paiement de ma commande :number.',
    ],
    'last_movement' => 'Dernière mise à jour : :date',
    'after_sales' => 'Pour un retour ou une demande de service, utilisez les moyens de contact ci-dessous ou ouvrez une demande depuis votre compte.',
    'reorder_title' => 'Commander à Nouveau',
    'reorder_unavailable' => 'L’article :name n’est plus en vente.',
    'summary' => [
        'title' => 'Récapitulatif de la commande',
        'date' => 'Date de commande',
        'quantity' => 'Quantité : :count',
        'contact' => 'Nous contacter',
        'payment_methods' => [
            'card' => 'Carte de débit ou de crédit',
            'bank_transfer' => 'Virement bancaire',
            'cash_on_delivery' => 'Paiement à la livraison',
        ],
        'totals' => [
            'subtotal' => 'Sous-total',
            'discount' => 'Remise',
            'shipping' => 'Livraison',
            'cash_on_delivery_fee' => 'Frais de paiement à la livraison',
            'tax' => 'TVA incluse',
            'total' => 'Montant total',
        ],
        'addresses' => [
            'shipping' => 'Adresse de livraison',
            'billing' => 'Adresse de facturation',
            'shipping_billing' => 'Adresse de livraison et de facturation',
        ],
    ],
    'delivered_on' => 'Livrée le :date',
    'checkout' => [
        'cod_products' => 'Le paiement à la livraison n’est pas disponible pour certains articles de votre panier.',
        'payment_region' => 'Ce mode de paiement n’est pas proposé dans votre région. Veuillez en choisir un autre.',
    ],
];
