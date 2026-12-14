<?php

declare(strict_types=1);

/*
| Texts of the Markdown mirrors of the public utility pages (cart, search, sign-in …): id => title and lines; the first line is the
| purpose, the rest are what the visitor can do. Nothing here is per-visitor data (AI-04, AI-08).
*/
return [
    'cart' => [
        'title' => 'Panier',
        'lines' => [
            'Le panier réunit avant la commande les produits ajoutés avec leurs dimensions. Son contenu est propre au visiteur et n’apparaît pas dans ce miroir.',
            'Consultez la dimension, la quantité et le prix de chaque produit ajouté.',
            'Modifiez une quantité ou retirez un produit.',
            'Passez au paiement quand vous êtes prêt.',
        ],
    ],
    'checkout' => [
        'title' => 'Paiement',
        'lines' => [
            'La page de paiement est l’étape où le panier devient une commande. Vous pouvez commander en invité, sans compte ; les informations personnelles n’apparaissent que dans la session du visiteur.',
            'Saisissez vos coordonnées et l’adresse de livraison.',
            'Saisissez les informations de facturation et choisissez le mode de paiement.',
            'Acceptez les mentions légales et validez la commande.',
        ],
    ],
    'compare' => [
        'title' => 'Comparer les produits',
        'lines' => [
            'La page de comparaison affiche côte à côte, caractéristique par caractéristique, les produits choisis. La sélection est propre au visiteur.',
            'Ajoutez des produits avec le bouton de comparaison des pages produit et catégorie.',
            'Examinez les différences de prix, de tissu et de caractéristiques.',
        ],
    ],
    'favorites' => [
        'title' => 'Favoris',
        'lines' => [
            'La page des favoris liste les produits que vous avez aimés pour y revenir. La liste est propre au visiteur.',
            'Ajoutez un produit avec le cœur de sa carte.',
            'Ouvrez un produit d’ici ou retirez-le des favoris.',
        ],
    ],
    'search' => [
        'title' => 'Recherche',
        'lines' => [
            'La recherche cherche un mot dans les produits, les catégories et les guides, et propose des résultats pendant la saisie.',
            'Saisissez le mot recherché dans le champ de recherche.',
            'Ouvrez un produit, une catégorie ou un article depuis les résultats.',
        ],
    ],
    'order_lookup' => [
        'title' => 'Suivre ma commande',
        'lines' => [
            'Le suivi de commande permet de connaître l’état de votre commande sans compte. Les données de commande n’apparaissent pas dans ce miroir.',
            'Saisissez les informations de votre confirmation de commande.',
            'Consultez l’état et l’avancement de la commande.',
        ],
    ],
    'privacy_request' => [
        'title' => 'Demande relative aux données personnelles',
        'lines' => [
            'Cette page est le formulaire pour exercer vos droits sur vos données personnelles : accès, rectification ou suppression.',
            'Choisissez le type de demande et indiquez vos coordonnées.',
            'Votre demande est enregistrée et, une fois votre identité vérifiée, traitée dans le délai légal.',
        ],
    ],
    'review_access' => [
        'title' => 'Donner un avis',
        'lines' => [
            'Cette page sert à donner un avis sur un produit acheté.',
            'Saisissez les informations qui vous ont été envoyées pour votre commande.',
            'Après vérification, vous accédez au formulaire d’avis.',
        ],
    ],
    'cookie_preferences' => [
        'title' => 'Préférences cookies',
        'lines' => [
            'Cette page permet de choisir les catégories de cookies que le site peut utiliser. Les cookies essentiels sont nécessaires au fonctionnement du site.',
            'Activez ou désactivez chaque catégorie séparément.',
            'Vous pouvez modifier votre choix à tout moment sur cette page.',
        ],
    ],
    'finder' => [
        'title' => 'Quel store plissé choisir',
        'lines' => [
            'Cette page vous aide, en quelques questions, à trouver le store plissé adapté à vos besoins.',
            'Choisissez la pièce, votre besoin de lumière et votre souhait d’intimité.',
            'Des produits adaptés sont proposés ; saisissez une dimension pour voir aussitôt le prix.',
        ],
    ],
    'samples' => [
        'title' => 'Échantillons de tissu',
        'lines' => [
            'Cette page permet de demander des échantillons de tissu pour les voir chez vous avant d’acheter.',
            'Choisissez les tissus et les couleurs souhaités.',
            'Indiquez vos coordonnées de livraison et envoyez la demande.',
        ],
    ],
    'version_history' => [
        'title' => 'Historique des versions',
        'lines' => [
            'Cette page liste les changements de version du site.',
        ],
    ],
    'auth_login' => [
        'title' => 'Connexion',
        'lines' => [
            'La page de connexion vous donne accès à votre compte client avec votre e-mail et votre mot de passe. Le compte affiche vos commandes, adresses, rendez-vous et factures.',
            'Saisissez votre e-mail et votre mot de passe.',
            'Si vous avez oublié votre mot de passe, utilisez la page de réinitialisation.',
        ],
    ],
    'auth_register' => [
        'title' => 'Créer un compte',
        'lines' => [
            'L’inscription crée un compte client. Le compte n’est pas obligatoire ; vous pouvez aussi commander en invité.',
            'Saisissez votre nom, votre e-mail et un mot de passe.',
            'Avec un compte, vous gérez commandes et adresses au même endroit.',
        ],
    ],
    'auth_password_reset_request' => [
        'title' => 'Mot de passe oublié',
        'lines' => [
            'Si vous avez oublié votre mot de passe, cette page vous envoie par e-mail un lien pour en définir un nouveau.',
            'Saisissez l’adresse e-mail de votre compte.',
            'Définissez un nouveau mot de passe avec le lien reçu.',
        ],
    ],
];
