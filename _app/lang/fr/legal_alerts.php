<?php

declare(strict_types=1);

return [
    'contract_not_filled' => [
        'title' => 'Un contrat n’a pas pu être rempli, les commandes sont refusées',
        'body' => ':detail',
    ],
    'copy_failed' => [
        'title' => 'Une copie du contrat n’a pas pu être produite',
        'body' => 'La commande :order reste valable, mais la copie PDF du contrat n’a pas pu être produite. Vérifiez la file d’attente et le moteur PDF.',
    ],
];
