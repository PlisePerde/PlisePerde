<?php

declare(strict_types=1);

return [
    'title' => 'Mouvements bancaires', 'model' => 'Mouvement bancaire',
    'booked_on' => 'Date de valeur', 'amount' => 'Montant', 'description' => 'Libellé', 'payer' => 'Émetteur', 'suggestion' => 'Commande proposée',
    'statuses' => ['open' => 'En attente', 'matched' => 'Rapproché', 'dismissed' => 'Écarté'],
    'strengths' => ['reference_amount' => 'le numéro de commande et le montant correspondent', 'reference' => 'le numéro correspond, le montant diffère', 'amount' => 'seul le montant correspond'],
    'import_help' => 'Export CSV ou Excel de la banque. La ligne d’en-tête doit contenir ces colonnes : :required. Colonne facultative : :optional. Les débits sont ignorés.',
    'approve' => 'Approuver', 'approve_help' => 'Le virement choisi est approuvé avec le montant et la date de ce mouvement. Il ne l’est pas si le montant est inférieur à la commande ; utilisez alors le contrôle des virements.',
    'dismiss' => 'Écarter', 'dismiss_help' => 'Le mouvement n’est lié à aucune commande et quitte la liste d’attente.',
    'approved' => 'Virement approuvé', 'dismissed' => 'Mouvement écarté', 'refused' => 'Aucune action : l’enregistrement a changé entre-temps ou le montant est insuffisant.',
    'empty' => 'Aucun mouvement en attente',
];
