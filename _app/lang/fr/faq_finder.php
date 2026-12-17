<?php

declare(strict_types=1);

return [
    'intro' => 'Un seul champ cherche dans toutes les questions et réponses du site : pages, guides, catégories et produits.',
    'count' => '[0,1] :count question|[2,*] :count questions',
    'search' => [
        'label' => 'Chercher dans les questions',
        'placeholder' => 'Par exemple : pose, mesure, délai de livraison',
        'found' => '{0} Aucune réponse correspondante.|{1} :count réponse trouvée.|[2,*] :count réponses trouvées.',
        'source' => 'Réponse publiée sur :',
    ],
    'ask' => [
        'title' => 'Pas de réponse ?',
        'text' => 'La question part à l’équipe ; la réponse arrive à l’adresse e-mail indiquée.',
        'button' => 'Poser une question',
    ],
    'empty' => [
        'title' => 'Aucune réponse ne correspond à cette recherche',
        'text' => 'Envoyer la question à l’équipe prend une minute. La réponse part à l’adresse e-mail indiquée.',
    ],
    'form' => [
        'title' => 'Envoyer une question',
        'text' => 'La réponse arrive par e-mail. Le nom et l’adresse n’apparaissent jamais sur le site.',
        'question' => 'Question',
        'name' => 'Nom et prénom',
        'email' => 'E-mail',
        'email_hint' => 'Sert uniquement à envoyer la réponse.',
        'submit' => 'Envoyer la question',
        'cancel' => 'Annuler',
        'sent' => 'La question est bien arrivée à l’équipe. La réponse partira à l’adresse e-mail indiquée.',
        'too_many' => 'Trop de questions en peu de temps. Réessayez un peu plus tard.',
    ],
];
