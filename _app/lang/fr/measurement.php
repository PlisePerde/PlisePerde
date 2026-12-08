<?php

declare(strict_types=1);

return [
    'errors' => [
        'points_incomplete' => 'Pour une mesure en trois points, saisissez les trois valeurs d’un côté.',
        'points_disagree' => 'La largeur mesurée doit être la plus petite des trois et la hauteur la plus grande.',
        'not_measurement_visit' => 'Les dimensions ne peuvent être saisies que pour une visite de prise de mesures.',
        'not_in_progress' => 'La visite doit avoir commencé avant la saisie des dimensions.',
        'size_missing' => 'Une largeur et une hauteur sont requises pour chaque ligne.',
        'unknown_line' => 'Cette ligne n’est pas un article sur mesure de la commande.',
        'out_of_limits' => 'La dimension de l’équipe est hors des limites du produit et ne peut pas être enregistrée.',
        'cannot_reprice' => 'Le prix de cette ligne n’a pas pu être recalculé (source du panier introuvable).',
        'production_started' => 'La fabrication de cette ligne a commencé ; sa dimension ne peut plus changer.',
        'stock_missing' => 'Le matériau nécessaire pour la nouvelle dimension n’est pas en stock.',
    ],
    'mail' => [
        'subject' => 'Les dimensions de votre commande :number ont été mises à jour',
        'heading' => 'Vos dimensions ont été mises à jour',
        'body' => 'Pour votre commande :number, nous avons retenu la dimension relevée sur place par notre équipe. Les dimensions mises à jour figurent ci-dessous.',
        'up' => 'Le total de votre commande a augmenté de :amount. Notre équipe vous contactera au sujet du paiement de la différence.',
        'down' => 'Le total de votre commande a diminué de :amount. Notre équipe vous contactera au sujet du remboursement de la différence.',
        'same' => 'Le total de votre commande n’a pas changé.',
    ],
    'task' => [
        'three_points' => 'Mesure en trois points (facultative)',
        'three_points_hint' => 'Une fois les trois valeurs saisies, la largeur prend la plus petite et la hauteur la plus grande.',
        'points' => ['wt' => 'Largeur en haut', 'wm' => 'Largeur au milieu', 'wb' => 'Largeur en bas', 'hl' => 'Hauteur à gauche', 'hc' => 'Hauteur au centre', 'hr' => 'Hauteur à droite'],
        'action' => 'Saisir les dimensions relevées',
        'customer_size' => 'Dimension indiquée par le client : :width × :height mm',
        'width' => 'Largeur relevée',
        'height' => 'Hauteur relevée',
    ],
];
