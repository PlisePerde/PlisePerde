<?php

declare(strict_types=1);

return [
    'pending_number' => 'Attribué à la confirmation de la commande',
    'public_note' => 'renseigné lors de la commande',
    'payment' => [
        'iyzico' => 'Paiement par carte (iyzico)',
        'paytr' => 'Paiement par carte (PayTR)',
        'bank_transfer' => 'Virement bancaire',
        'cash_on_delivery' => 'Paiement à la livraison',
    ],
    'line' => [
        'quantity' => 'Quantité : :count',
        'unit_price' => 'Prix unitaire (taxes comprises) : :amount',
        'discount' => 'Remise : :amount',
        'total' => 'Total de la ligne (taxes comprises) : :amount',
        'exempt' => 'Exclu du droit de rétractation (sur mesure)',
        'withdrawable' => 'Droit de rétractation applicable',
    ],
    'services_included' => ':amount (compris dans le sous-total)',
    'notice' => [
        'exempt' => 'Ligne :lines : ces biens sont réalisés sur mesure selon vos indications ; le droit de rétractation ne s’applique donc pas. Vos droits légaux en cas de défaut, de dommage lors du transport ou d’erreur de livraison restent inchangés.',
        'standard' => '[0,1] Ligne :lines : vous pouvez vous rétracter sans donner de motif dans un délai de :days jour à compter de la livraison.|[2,*] Ligne :lines : vous pouvez vous rétracter sans donner de motif dans un délai de :days jours à compter de la livraison.',
        'standard_no_days' => 'Ligne :lines : vous pouvez vous rétracter sans donner de motif dans le délai légal à compter de la livraison.',
    ],
    'delivery' => [
        'within' => '{1} Livraison au plus tard dans un délai de :days jour à compter de la date de commande.|[2,*] Livraison au plus tard dans un délai de :days jours à compter de la date de commande.',
        'exceeds' => '[0,1] (Cette date se situe à plus de :days jour de la date de commande ; veuillez en tenir compte avant de payer.)|[2,*] (Cette date se situe à plus de :days jours de la date de commande ; veuillez en tenir compte avant de payer.)',
    ],
];
