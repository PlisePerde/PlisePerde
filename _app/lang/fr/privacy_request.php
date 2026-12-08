<?php

declare(strict_types=1);

return [
    'mail' => [
        'subject' => 'Confirmez votre demande relative à vos données personnelles',
        'heading' => 'Confirmez votre demande',
        'body' => '[0,1] Nous avons reçu une demande concernant vos données personnelles. Pour confirmer qu’elle vient de vous, cliquez sur le bouton ci-dessous dans un délai de :hours heure. Si vous n’êtes pas à l’origine de cette demande, vous pouvez ignorer ce message.|[2,*] Nous avons reçu une demande concernant vos données personnelles. Pour confirmer qu’elle vient de vous, cliquez sur le bouton ci-dessous dans un délai de :hours heures. Si vous n’êtes pas à l’origine de cette demande, vous pouvez ignorer ce message.',
        'button' => 'Confirmer ma demande',
        'footer' => 'Envoyé au nom de :brand.',
    ],
    'form' => [
        'title' => 'Demande relative aux données personnelles',
        'intro' => 'Utilisez ce formulaire pour exercer vos droits au titre de la KVKK (loi turque sur la protection des données personnelles). Nous enverrons un lien de confirmation à votre adresse e-mail afin de vérifier votre identité.',
        'email' => 'Adresse e-mail',
        'kind' => 'Type de demande',
        'kinds' => [
            'portability' => 'Je souhaite recevoir mes données dans un format portable',
            'recipients' => 'Je souhaite savoir à qui mes données ont été communiquées',
            'notify_recipients' => 'Je souhaite que les destinataires de mes données soient informés de la rectification ou de l’effacement',
            'restriction' => 'Je souhaite limiter le traitement de mes données',
            'export' => 'Je souhaite une copie de mes données',
            'erasure' => 'Je souhaite la suppression de mes données',
            'rectification' => 'Je souhaite la rectification de mes données',
            'objection' => 'Je m’oppose au traitement de mes données',
        ],
        'description' => 'Précisions (facultatif)',
        'submit' => 'Envoyer la demande',
        'sent' => 'Nous avons bien reçu votre demande. Un lien de confirmation a été envoyé à votre adresse e-mail ; votre demande est traitée dès que vous cliquez dessus.',
        'too_many' => 'Trop de tentatives. Veuillez réessayer dans un instant.',
    ],
    'verified' => [
        'title' => 'Confirmation de la demande',
        'ask' => 'Confirmez-vous que cette adresse e-mail est la vôtre et que vous avez fait cette demande ?',
        'button' => 'Oui, je confirme',
        'ok' => 'Vous avez confirmé votre demande. Nous vous répondrons dans le délai légal.',
        'bad' => 'Ce lien de confirmation est invalide ou a expiré. Veuillez refaire votre demande.',
    ],
    'staff' => [
        'review_free_text' => '{1} Le compte supprimé (:reference) a :count avis ou question publié ; vérifiez que le texte ne contient pas de données personnelles.|[2,*] Le compte supprimé (:reference) a :count avis ou questions publiés ; vérifiez que les textes ne contiennent pas de données personnelles.',
        'due_soon' => '[0,1] Une demande relative aux données personnelles arrive à échéance dans :days jour (échéance :date).|[2,*] Une demande relative aux données personnelles arrive à échéance dans :days jours (échéance :date).',
        'overdue' => 'Une demande relative aux données personnelles est en retard (échéance :date).',
    ],
];
