<?php

declare(strict_types=1);

return [
    '401' => [
        'title' => 'Veuillez vous connecter',
        'description' => 'Connectez-vous à votre compte pour voir cette page.',
    ],
    '403' => [
        'title' => 'Vous n’avez pas accès à cette page',
        'description' => 'Vérifiez que vous êtes connecté avec le bon compte.',
    ],
    '404' => [
        'title' => 'Page introuvable',
        'description' => 'La page recherchée a peut-être été déplacée ou supprimée.',
    ],
    '410' => [
        'title' => 'Ce contenu n’est plus disponible',
        'description' => 'Vous pouvez consulter des produits similaires.',
    ],
    '419' => [
        'title' => 'Votre session a expiré',
        'description' => 'Pour votre sécurité, actualisez la page et réessayez.',
    ],
    '400' => [
        'title' => 'Requête invalide',
        'description' => 'Nous n’avons pas compris votre requête. Vérifiez l’adresse et réessayez.',
    ],
    '405' => [
        'title' => 'Action non autorisée',
        'description' => 'Cette adresse ne peut pas être ouverte ainsi. Vous pouvez continuer depuis la page d’accueil.',
    ],
    '408' => [
        'title' => 'Délai de la requête dépassé',
        'description' => 'Votre requête n’a pas pu aboutir à temps. Veuillez réessayer.',
    ],
    '413' => [
        'title' => 'Les données envoyées sont trop volumineuses',
        'description' => 'Ce que vous avez envoyé dépasse la taille autorisée. Réessayez avec un fichier plus petit.',
    ],
    '414' => [
        'title' => 'L’adresse est trop longue',
        'description' => 'L’adresse que vous avez tenté d’ouvrir est trop longue. Réessayez avec une adresse plus courte.',
    ],
    '422' => [
        'title' => 'La demande n’a pas pu aboutir',
        'description' => 'Nous n’avons pas pu traiter les informations envoyées. Vérifiez-les et réessayez.',
    ],
    '429' => [
        'title' => 'Trop de tentatives',
        'description' => 'Veuillez réessayer dans :wait.',
    ],
    '500' => [
        'title' => 'Une erreur inattendue s’est produite',
        'description' => 'Nous avons enregistré le problème. Code d’erreur à communiquer à notre service client : :reference',
    ],
    '503' => [
        'title' => 'Nous effectuons une courte maintenance',
        'description' => 'Nous serons de retour très bientôt.',
    ],
    'label' => 'Erreur :code',
    'unavailable' => [
        'title' => 'Ce contenu n’est pas disponible dans cette langue',
        'description' => 'Vous pouvez le consulter dans les langues ci-dessous.',
    ],
    'not_found' => [
        'search_title' => 'Trouvons ensemble',
        'search_hint' => 'Saisissez un produit, une catégorie ou un nom de page : nous affichons les résultats les plus proches.',
        'popular' => 'Les plus recherchés',
        'similar' => 'Cherchiez-vous ceci ?',
        'categories' => 'Parcourir les catégories',
        'help' => 'Nous sommes là pour vous aider',
        'measure' => ['title' => 'Saisir vos mesures', 'text' => 'Indiquez vos dimensions et voyez le prix tout de suite.'],
        'showroom' => ['title' => 'Rendez-vous en showroom', 'text' => 'Prenez rendez-vous pour voir les tissus sur place.'],
        'whatsapp' => ['title' => 'Écrivez-nous sur WhatsApp', 'text' => 'Posez votre question, nous répondons aussitôt.'],
    ],
    'actions' => [
        'home' => 'Accueil',
        'admin_home' => 'Retour à l’administration',
        'retry' => 'Réessayer',
        'refresh' => 'Actualiser la page',
        'sign_in' => 'Se connecter',
        'call' => 'Appeler',
        'whatsapp' => 'WhatsApp',
        'email' => 'Envoyer un e-mail',
        'return_at' => 'Retour prévu : :time',
    ],
];
