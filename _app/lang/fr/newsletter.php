<?php

declare(strict_types=1);

return [
    'mail' => [
        'subject' => 'Confirmez votre inscription à la newsletter',
        'heading' => 'Confirmez votre adresse e-mail',
        'body' => '[0,1] Nous avons reçu une demande d’inscription à la newsletter. Pour confirmer que vous souhaitez recevoir nos offres et actualités par e-mail, cliquez sur le bouton ci-dessous dans un délai de :hours heure. Si vous n’êtes pas à l’origine de cette demande, vous pouvez ignorer ce message.|[2,*] Nous avons reçu une demande d’inscription à la newsletter. Pour confirmer que vous souhaitez recevoir nos offres et actualités par e-mail, cliquez sur le bouton ci-dessous dans un délai de :hours heures. Si vous n’êtes pas à l’origine de cette demande, vous pouvez ignorer ce message.',
        'button' => 'Confirmer mon inscription',
        'footer' => 'Envoyé au nom de :brand.',
    ],
    'confirm' => [
        'title' => 'Confirmation de l’inscription à la newsletter',
        'ask' => 'Confirmez-vous vouloir recevoir nos offres et actualités par e-mail ?',
        'button' => 'Oui, je confirme',
        'done' => 'Merci, votre inscription à la newsletter est confirmée.',
        'bad' => 'Ce lien de confirmation est invalide ou a expiré. Veuillez vous inscrire de nouveau à la newsletter.',
    ],
    'form' => [
        'title' => 'Newsletter',
        'intro' => 'Recevez en avant-première nos nouveautés et nos offres.',
        'email' => 'Votre adresse e-mail',
        'agree' => 'Je souhaite recevoir les offres et actualités par e-mail',
        'agree_required' => 'Cochez la case de consentement pour continuer.',
        'notice' => 'Notice d’information sur le traitement des données personnelles',
        'submit' => 'S’inscrire',
        'sent' => 'Votre demande a bien été reçue. Si votre adresse n’est pas encore inscrite, nous avons envoyé un lien de confirmation ; votre inscription est finalisée dès que vous cliquez dessus.',
        'too_many' => 'Trop de tentatives. Veuillez réessayer dans un instant.',
    ],
];
