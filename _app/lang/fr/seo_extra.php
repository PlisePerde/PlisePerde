<?php

declare(strict_types=1);

return [
    'api' => [
        'title' => 'Merchant API',
        'summary' => 'Dernier envoi :time — :sent envoyés, :removed retirés, :failed en échec',
        'errors' => 'Produits en échec',
    ],
    'og_media' => 'Image de partage (Open Graph)',
    'og_media_hint' => 'Choisissez une image de la médiathèque ; sans choix, l’image par défaut commune est utilisée.',
    'schema_override' => 'Fragment JSON-LD (avancé)',
    'schema_override_hint' => 'Un objet schema.org ajouté au graphe de données structurées de la page. « @type » est obligatoire ; n’écrivez pas « @context ».',
    'canonical_invalid' => 'L’adresse canonique doit être une URL valide commençant par http:// ou https://.',
    'schema_errors' => [
        'too_long' => 'Le fragment JSON-LD est trop long.',
        'invalid_json' => 'Ce n’est pas un JSON valide.',
        'not_an_object' => 'Le fragment doit être un seul objet JSON.',
        'type_not_allowed' => 'Ce "@type" n’est pas autorisé (autorisés : Product, CollectionPage, BlogPosting, WebPage, FAQPage, ContactPage).',
        'missing_type' => 'Le champ « @type » est obligatoire.',
        'context_not_allowed' => 'N’écrivez pas « @context » ; la page ajoute le sien.',
    ],
    'signal_conflict' => 'Attention : ces signaux sont activés alors que tous les robots concernés sont désactivés : :signals',
    'google_category' => 'Catégorie de produit Google',
    'google_category_hint' => 'Entrée de la taxonomie des produits Google pour Merchant Center ; sans valeur, la catégorie parente est utilisée.',
    'states' => [
        'ready' => 'Prêt',
        'not_generated' => 'Pas encore généré',
        'zone_inactive' => 'Zone désactivée',
        'currency_mismatch' => 'La devise de la zone ne correspond pas au flux',
    ],
];
