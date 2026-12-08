<?php

declare(strict_types=1);

return [
    'late_delivery' => [
        'title' => 'Akkoord met latere levering',
        'consent' => 'De verwachte leverdatum (:date) valt na de maximale levertermijn van :days dagen. Ik ga er afzonderlijk mee akkoord mijn bestelling op die datum te ontvangen.',
        'required' => 'De verwachte leverdatum valt na de maximale levertermijn. Ga afzonderlijk akkoord met deze datum om verder te gaan.',
    ],
    'service_early_start' => [
        'title' => 'Vroege start van de dienst',
        'consent' => 'Ik verzoek uitdrukkelijk dat de meet- en montagedienst begint voordat de herroepingstermijn verstrijkt. Als ik herroep, accepteer ik dat ik de reeds uitgevoerde dienst betaal.',
    ],
    'import_charges' => [
        'customer' => 'Bij leveringen naar het buitenland zijn invoerrechten, importbelastingen en inklaringskosten die uw land kan heffen niet in het getoonde totaalbedrag inbegrepen; worden ze geheven, dan betaalt u ze zelf.',
        'seller' => 'Bij leveringen naar het buitenland betaalt de verkoper de invoerrechten, importbelastingen en inklaringskosten die uw land kan heffen; u wordt niet om een extra bedrag gevraagd.',
    ],
    'proof' => [
        'reference' => 'Vervoerder en trackingnummer',
        'hint' => 'Hebt u het artikel al verzonden, meld dat dan hier; bij herroeping kan de terugbetaling dan plaatsvinden zonder te wachten tot het pakket bij ons is.',
        'send' => 'Verzendbewijs doorgeven',
        'saved' => 'Uw verzendgegevens zijn opgeslagen.',
        'recorded' => 'Door u gemelde zending: :reference',
    ],
];
