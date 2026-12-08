<?php

declare(strict_types=1);

return [
    'related' => [
        'title' => 'Enregistrements liés',
        'none' => 'Aucun enregistrement lié.',
        'kind' => 'Type',
        'number' => 'Numéro',
        'invoice' => 'Facture',
        'shipment' => 'Expédition',
        'production' => 'Ordre de fabrication',
        'appointment' => 'Rendez-vous',
        'return' => 'Demande de retour',
        'service' => 'Demande de service',
        'message' => 'Message envoyé',
    ],
    'references' => [
        'action' => 'Références du prestataire',
        'payment_id' => 'Identifiant de paiement du prestataire',
        'conversation_key' => 'Clé de conversation',
        'status' => 'État de la tentative',
        'at' => 'Date',
    ],
    'attempt_statuses' => [
        'pending' => 'En attente',
        'requires_action' => 'En attente du client',
        'processing' => 'En cours',
        'succeeded' => 'Réussi',
        'failed' => 'Échoué',
        'unknown' => 'Résultat inconnu',
        'cancelled' => 'Annulé',
        'expired' => 'Expiré',
    ],
    'methods' => [
        'iyzico' => 'Carte (iyzico)',
        'paytr' => 'Carte (PayTR)',
        'bank_transfer' => 'Virement bancaire',
        'cash_on_delivery' => 'Paiement à la livraison',
    ],
    'title' => 'Paiements',
    'none' => 'Aucune tentative de paiement.',
    'method' => 'Mode de paiement',
    'due' => 'Paiement attendu avant',
    'transfer_notice' => 'Avis de virement',
];
