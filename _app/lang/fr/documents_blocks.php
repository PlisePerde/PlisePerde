<?php

declare(strict_types=1);

return [
    'page' => 'Page :page / :pages',
    'commercial' => [
        'title' => ':value',
        'tax_office' => 'Centre des impôts : :value',
        'tax_number' => 'N° fiscal : :value',
        'mersis' => 'MERSIS : :value',
        'trade_registry' => 'N° du registre du commerce : :value',
        'chamber' => 'Chambre professionnelle : :value',
        'kep' => 'E-mail recommandé (KEP) : :value',
    ],
    'order' => [
        'date' => 'Date de commande',
        'status' => 'État de la commande',
        'payment' => 'Mode de paiement',
        'installments' => 'Paiement échelonné',
        'installment_count' => ':count échéances',
        'single_payment' => 'Paiement en une fois',
        'note' => 'Remarque sur la commande',
    ],
    'customer' => [
        'title' => 'Client',
        'phone' => 'Téléphone',
        'email' => 'E-mail',
        'address' => 'Adresse de livraison',
        'province' => 'Province de livraison',
    ],
    'line' => [
        'no' => 'Ligne',
        'unit_price_net' => 'Prix unitaire (HT)',
        'unit_price_gross' => 'Prix unitaire (TTC)',
        'discount' => 'Remise',
        'total_net' => 'Total de la ligne (HT)',
        'total_gross' => 'Total de la ligne (TTC)',
    ],
    'totals' => [
        'subtotal' => 'Sous-total (HT)',
        'discount' => 'Remise',
        'shipping' => 'Livraison',
        'tax_base' => 'Base TVA',
        'vat' => 'TVA (:rate)',
        'total' => 'Total général',
    ],
    'shipping' => [
        'title' => 'Livraison',
        'parcels' => 'Nombre de colis',
        'weight' => 'Poids',
        'shipment' => 'N° d’envoi',
    ],
    'production' => [
        'no_jobs' => 'Cette commande n’a pas encore de tâche de fabrication ; la feuille se remplira dès que la tâche sera ouverte.',
        'nothing_to_pick' => 'Les commandes sélectionnées n’ont aucun matériau réservé ; il n’y a rien à préparer.',
        'reprint' => 'RÉIMPRESSION',
        'job' => 'Ordre de fabrication',
        'lot' => 'N° de lot',
        'note' => 'Remarque',
        'open_job' => 'Scanner pour ouvrir la tâche',
        'barcode' => 'Code-barres de la ligne',
    ],
    'delivery_receipt' => [
        'date' => 'Date',
    ],
    'warranty' => [
        'excluded_title' => 'Cas non couverts par la garantie',
        'excluded' => 'Pour les cas non couverts par la garantie, les dispositions du contrat de vente et des conditions de garantie s’appliquent.',
        'service' => 'Scannez le code QR pour ouvrir une demande de service.',
    ],
    'blocked_missing_locale' => 'Le document n’a pas pu être créé, car un texte manque dans sa langue.',
    'installation' => [
        'title' => 'Fiche de pose',
        'kind' => 'Type d’intervention',
        'scheduled' => 'Horaire du rendez-vous',
        'address' => 'Adresse',
        'directions' => 'Indications d’accès',
        'signature' => 'Signature de l’équipe',
    ],
];
