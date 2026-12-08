<?php

declare(strict_types=1);

return [
    'sku' => 'Référence (SKU)',
    'delivery_note' => [
        'title' => 'Bon de livraison',
        'shipment' => 'N° d’envoi',
        'tracking' => 'N° de suivi',
        'tracking_pending' => 'Pas encore attribué',
        'date' => 'Date d’expédition',
        'address' => 'Adresse de livraison',
        'address_hidden' => 'L’adresse de livraison n’apparaît pas dans cette version.',
        'delivered_by' => 'Remis par',
        'received_by' => 'Reçu par',
        'name_signature' => 'Nom, date et signature',
        'legal_note' => 'Ce document n’est ni une facture ni un bon de livraison électronique officiel.',
    ],
    'barcode_labels' => [
        'title' => 'Étiquette code-barres',
    ],
    'actions' => [
        'delivery_note' => 'Télécharger le bon de livraison',
        'order_labels' => 'Télécharger les étiquettes de la commande',
        'not_found' => 'Aucun enregistrement correspondant.',
    ],
];
