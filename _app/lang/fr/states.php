<?php

declare(strict_types=1);

// Panneaux d'état, image de remplacement, bloc de nouvel essai et zone asynchrone.
return [
    'variants' => [
        'empty' => ['title' => 'Rien à afficher pour le moment', 'message' => 'Dès qu’il y aura quelque chose à voir, cela apparaîtra ici.'],
        'no_results' => ['title' => 'Aucun résultat trouvé', 'message' => 'Essayez un autre terme de recherche ou retirez certains filtres.'],
        'error' => ['title' => 'Une erreur est survenue', 'message' => 'Nous n’avons pas pu traiter votre demande. Veuillez réessayer.'],
        'offline' => ['title' => 'Vous êtes hors ligne', 'message' => 'Vérifiez votre connexion internet et réessayez.'],
        'maintenance' => ['title' => 'Maintenance en cours', 'message' => 'La boutique est en cours de mise à jour et sera de retour sous peu.'],
        'forbidden' => ['title' => 'Accès refusé', 'message' => 'Votre compte ne peut pas ouvrir cette page. Connectez-vous avec un autre compte ou contactez-nous.'],
        'session_expired' => ['title' => 'Votre session a expiré', 'message' => 'Pour votre sécurité, vous avez été déconnecté. Reconnectez-vous pour continuer.'],
        'not_found' => ['title' => 'Page introuvable', 'message' => 'La page a peut-être été déplacée, ou l’adresse contient une faute de frappe.'],
        'partial_failure' => ['title' => 'Une partie de la page n’a pas pu se charger', 'message' => 'Le reste de la page fonctionne. Essayez de recharger cette partie.'],
        'rate_limited' => ['title' => 'Trop de tentatives', 'message' => 'Veuillez patienter un instant avant de réessayer.'],
    ],
    'retry' => 'Réessayer',
    'retrying' => 'Nouvel essai en cours',
    'report' => 'Signaler un problème',
    'image' => ['unavailable' => 'Image indisponible', 'reload' => 'Recharger l’image'],
    'async' => ['loading' => 'Chargement en cours'],
    'retry_block' => ['message' => 'Cette partie n’a pas pu être chargée.'],
];
