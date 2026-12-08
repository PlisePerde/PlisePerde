<?php

declare(strict_types=1);

return [
    'greeting' => 'Bonjour, :name',
    'subtitle' => 'Gérez ici vos commandes, vos rendez-vous et les informations de votre compte.',
    'dealer_code' => 'Code revendeur :code',
    'actions' => [
        'title' => 'À traiter',
        'bank_transfer' => [
            'title' => 'Le paiement de la commande :number est en attente',
            'detail' => 'Date limite du virement : :date. Passé ce délai, la commande est annulée.',
            'label' => 'Coordonnées de paiement',
        ],
        'appointment' => [
            'title' => 'Prochain rendez-vous : :kind',
            'detail' => ':date · :status',
            'label' => 'Mes rendez-vous',
        ],
        'reviews' => [
            'title' => '[0,1] :count produit attend votre avis|[2,*] :count produits attendent votre avis',
            'detail' => 'Votre expérience aide les autres clients.',
            'label' => 'Donner mon avis',
        ],
        'returns' => [
            'title' => '[0,1] Vous avez :count retour en cours|[2,*] Vous avez :count retours en cours',
            'detail' => 'Suivez le statut et le remboursement sur la page des retours.',
            'label' => 'Mes retours',
        ],
        'service_requests' => [
            'title' => '[0,1] Vous avez :count demande de SAV en cours|[2,*] Vous avez :count demandes de SAV en cours',
            'detail' => 'Consultez l’étape et les réponses sur la page du service.',
            'label' => 'Mes demandes de SAV',
        ],
    ],
    'active_order' => [
        'title' => 'Où est ma commande ?',
        'empty' => 'Aucune commande n’est en route pour le moment.',
        'status' => 'Statut',
        'carrier' => 'N° de suivi',
        'details' => 'Détail de la commande',
    ],
    'recent_orders' => [
        'title' => 'Dernières commandes',
        'all' => 'Voir toutes les commandes',
    ],
    'profile' => [
        'progress' => ':done étapes sur :total sont terminées.',
        'done' => 'Terminé',
        'complete' => 'Compléter',
        'benefit' => [
            'name' => 'Vos commandes et documents portent le bon nom.',
            'email' => 'Le suivi des commandes et la réinitialisation du mot de passe vous parviennent en toute sécurité.',
            'phone' => 'Connectez-vous avec votre téléphone et restez joignable pour la livraison.',
            'phone_saved' => 'Nous pouvons vous joindre facilement pour la livraison et la pose.',
            'address' => 'Ne ressaisissez plus votre adresse à la prochaine commande.',
            'consent' => 'Vous choisissez comment avoir de nos nouvelles.',
        ],
        'title' => 'Complétez votre compte',
        'percent' => 'Votre compte est complété à :percent %',
        'missing' => [
            'phone_saved' => 'Ajoutez votre numéro de téléphone',
            'name' => 'Ajoutez votre prénom et votre nom',
            'email' => 'Vérifiez votre adresse e-mail',
            'phone' => 'Vérifiez votre numéro de téléphone',
            'address' => 'Enregistrez une adresse de livraison',
            'consent' => 'Enregistrez vos préférences d’e-mails et de SMS',
        ],
    ],
    'help' => [
        'whatsapp_name' => 'WhatsApp',
        'phone' => 'Téléphone',
        'email' => 'E-mail',
        'hours' => 'Horaires d’ouverture',
        'title' => 'Besoin d’aide ?',
        'subtitle' => 'Contactez-nous pour la prise de mesures, une commande ou la pose.',
        'whatsapp' => 'Écrire sur WhatsApp',
    ],
    'quick' => [
        'windows' => 'Mes fenêtres',
        'title' => 'Actions rapides',
        'shop' => 'Poursuivre mes achats',
        'measure' => 'Prendre rendez-vous pour un métré',
        'orders' => 'Mes commandes',
        'return' => 'Demande de retour',
        'service' => 'Demande de SAV',
        'invoices' => 'Mes factures',
        'addresses' => 'Mes adresses',
    ],
    'arrivals' => [
        'title' => 'Nouveautés',
        'subtitle' => 'Les derniers ajouts à la collection.',
    ],
];
