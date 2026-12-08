<?php

declare(strict_types=1);

return [
    'dealer_prefix_invalid' => 'Le préfixe ne peut contenir que les lettres majuscules de A à Z.',
    'sms_code_off' => 'L’envoi de codes par SMS est désactivé pour le moment. Saisissez votre adresse e-mail.',
    'sign_in_throttled' => 'Trop de tentatives. Réessayez dans :seconds secondes.',
    'reset_throttled' => 'Trop de demandes. Réessayez dans :seconds secondes.',
    'password_confirm_blocked' => 'Trop de tentatives erronées. Réessayez un peu plus tard.',
    'password_confirm_wrong' => 'Le mot de passe actuel est incorrect.',
    'phone_not_mobile' => 'Saisissez un numéro de portable pouvant recevoir des SMS.',
    'profile' => [
        'language' => 'Langue préférée',
        'language_help' => 'Les e-mails et les documents sont envoyés dans cette langue.',
        'pending_email' => 'Votre adresse actuelle reste valable tant que vous n’avez pas saisi le code envoyé à :email.',
        'pending_phone' => 'Votre numéro actuel reste valable tant que vous n’avez pas saisi le code envoyé au :phone.',
        'send_email_code' => 'Envoyer un code à la nouvelle adresse',
        'confirm_email' => 'Confirmer la nouvelle adresse e-mail',
        'cancel_pending' => 'Annuler la modification en attente',
        'pending_cancelled' => 'La modification en attente a été annulée.',
        'email_code_sent' => 'Un code de vérification a été envoyé à votre nouvelle adresse e-mail.',
        'email_changed' => 'Votre adresse e-mail a été modifiée.',
        'phone_waiting' => 'Votre numéro actuel reste valable tant que le nouveau n’est pas vérifié.',
        'consent_whatsapp' => 'Je souhaite recevoir les offres et actualités sur WhatsApp',
    ],
    'register' => [
        'privacy_notice' => 'Le traitement de vos données personnelles est expliqué ici : <a href=":url" target="_blank" rel="noopener" class="underline">:name</a>.',
    ],
    'security' => [
        'other_devices' => 'Se déconnecter des autres appareils',
        'other_devices_help' => 'Toutes les sessions sauf celle-ci sont fermées. Confirmez avec votre mot de passe actuel ou un code envoyé par e-mail.',
        'send_code' => 'M’envoyer un code par e-mail',
        'code_sent' => 'Un code a été envoyé à votre adresse e-mail.',
        'code_failed' => 'Le code n’a pas pu être envoyé. Réessayez dans un instant.',
        'code_invalid' => 'Le code est erroné ou a expiré.',
        'code' => 'Code reçu par e-mail',
        'other_devices_done' => 'Les sessions sur les autres appareils ont été fermées.',
    ],
    'reset_link_expired' => 'Le lien de réinitialisation a expiré ou n’est pas valide. Demandez un nouveau lien.',
    'notice' => [
        'button' => 'Vérifier la sécurité du compte',
        'password' => [
            'subject' => 'Votre mot de passe a été modifié',
            'body' => 'Le mot de passe de votre compte a été modifié. Si vous n’êtes pas à l’origine de ce changement, réinitialisez-le immédiatement et contactez-nous.',
        ],
        'email' => [
            'subject' => 'Votre adresse e-mail a été modifiée',
            'body' => 'L’adresse e-mail de votre compte a été modifiée. Si vous n’êtes pas à l’origine de ce changement, contactez-nous immédiatement.',
        ],
        'phone' => [
            'subject' => 'Votre numéro de téléphone a été modifié',
            'body' => 'Le numéro de téléphone de votre compte a été modifié. Si vous n’êtes pas à l’origine de ce changement, changez immédiatement votre mot de passe et contactez-nous.',
        ],
    ],
    'erased' => [
        'subject' => 'Votre compte a été supprimé',
        'body' => 'Comme vous l’avez demandé, votre compte a été supprimé et vos données personnelles ont été anonymisées. Les commandes et factures que la loi impose de conserver le sont jusqu’à la fin du délai légal.',
    ],
    'address' => [
        'country' => 'Pays',
        'region' => 'État / région',
        'city' => 'Ville',
        'postal_invalid' => 'Le code postal ne correspond pas au format du pays choisi.',
        'service_area' => 'Pose et prise de mesures disponibles',
    ],
    'orders' => [
        'status_filter' => 'Statut',
    ],
    'returns' => [
        'refund_done' => ':amount (effectué)',
        'refund_pending' => ':amount (en cours)',
        'refund' => 'Remboursement',
    ],
    'guest_checkout_disabled' => 'Connectez-vous ou inscrivez-vous pour commander.',
    'group_changed' => 'Votre groupe client a changé : les prix de votre panier ont été actualisés. Vérifiez le nouveau total.',
];
