<?php

declare(strict_types=1);

return [
    'late_delivery' => [
        'title' => 'Accord pour une livraison plus tardive',
        'consent' => 'La date de livraison prévue (:date) dépasse le délai maximal de livraison de :days jours. J’accepte séparément de recevoir ma commande à cette date.',
        'required' => 'La date de livraison prévue dépasse le délai maximal de livraison. Pour continuer, veuillez accepter cette date séparément.',
    ],
    'service_early_start' => [
        'title' => 'Début anticipé du service',
        'consent' => 'Je demande expressément que le service de mesure et de pose commence avant la fin du délai de rétractation. Si je me rétracte, j’accepte de payer la partie du service déjà exécutée.',
    ],
    'import_charges' => [
        'customer' => 'Pour les livraisons à l’étranger, les droits de douane, les taxes à l’importation et les frais de dédouanement que votre pays peut percevoir ne sont pas compris dans le total affiché ; s’ils sont perçus, ils sont à votre charge.',
        'seller' => 'Pour les livraisons à l’étranger, les droits de douane, les taxes à l’importation et les frais de dédouanement que votre pays peut percevoir sont à la charge du vendeur ; aucun supplément ne vous sera demandé.',
    ],
    'proof' => [
        'reference' => 'Transporteur et numéro de suivi',
        'hint' => 'Si vous avez déjà expédié l’article, indiquez-le ici ; en cas de rétractation, le remboursement peut alors avoir lieu sans attendre la réception du colis.',
        'send' => 'Envoyer la preuve d’expédition',
        'saved' => 'Vos informations d’expédition ont été enregistrées.',
        'recorded' => 'Envoi que vous avez signalé : :reference',
    ],
];
