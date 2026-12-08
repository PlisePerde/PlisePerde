<?php

declare(strict_types=1);

return [
    'issued_on' => 'Date d’émission du document',
    'issued_on_help' => 'Saisissez la date figurant sur le document.',
    'mark_cancelled' => 'Marquer comme annulée',
    'mark_cancelled_help' => 'À utiliser uniquement pour un document réellement annulé ou refusé chez l’intégrateur ou sur le portail. Le client ne peut plus le télécharger et la commande revient dans la liste sans facture.',
    'cancelled_on' => 'Date d’annulation',
    'cancel_reason' => 'Motif d’annulation',
    'cancelled' => 'Le document a été enregistré comme annulé.',
    'cancel_refused' => 'L’état du document ne permet pas cette action.',
    'status_cancelled' => 'Le prestataire a signalé que le document n’est plus valide ; il a été enregistré comme annulé.',
    'reissue' => 'Émettre un nouveau document de vente en remplacement',
    'reissue_help' => 'Un nouveau document au montant actuel de la commande est émis à la place du document de vente annulé ou refusé. Cette opération n’est possible qu’une seule fois par document.',
    'reissued' => 'Un nouveau document de vente a été demandé.',
    'provider_mismatch' => 'La facture n’a pas été émise avec ce prestataire ; rétablissez le prestataire de facturation électronique pour vérifier son statut.',
];
