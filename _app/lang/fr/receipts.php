<?php

declare(strict_types=1);

return [
    'store' => [
        'title' => 'Déclarer votre paiement',
        'file' => 'Justificatif de virement',
        'hint' => 'PDF, JPG, PNG ou WebP. Envoyez le justificatif de votre virement ou cliquez simplement sur « J’ai payé ».',
        'upload' => 'Envoyer le justificatif',
        'paid' => 'J’ai payé',
        'under_review' => 'Votre déclaration de paiement a bien été enregistrée. Nous confirmerons votre commande dès réception du virement sur notre compte.',
        'rejected' => 'Le virement n’a pas pu être confirmé. Veuillez envoyer un nouveau justificatif.',
        'too_many' => 'Trop de tentatives. Veuillez réessayer dans un instant.',
        'refused' => 'Action impossible pour le moment. Le justificatif est illisible, trop volumineux ou le nombre de justificatifs autorisé est atteint.',
    ],
    'admin' => [
        'reused_short' => 'Le même fichier figure sur une autre commande',
        'reused_heading' => 'Ce justificatif est aussi utilisé sur une autre commande',
        'reused' => 'Le même fichier est également joint à ces commandes : :orders. Vérifiez le mouvement bancaire avant d’approuver ; un seul virement a pu payer deux commandes.',
        'receipts_count' => 'Nombre de justificatifs',
        'review_overdue' => 'Examen en retard',
        'download' => 'Télécharger le justificatif',
        'choose' => 'Justificatif de virement',
    ],
];
