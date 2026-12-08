<?php

declare(strict_types=1);

return [
    'greeting' => 'Hallo, :name',
    'subtitle' => 'Beheer hier uw bestellingen, afspraken en accountgegevens.',
    'dealer_code' => 'Dealercode :code',
    'actions' => [
        'title' => 'Wacht op u',
        'bank_transfer' => [
            'title' => 'De betaling voor bestelling :number is nog niet ontvangen',
            'detail' => 'Uiterste overschrijvingsdatum: :date. Daarna wordt de bestelling geannuleerd.',
            'label' => 'Betaalgegevens',
        ],
        'appointment' => [
            'title' => 'Aankomende afspraak: :kind',
            'detail' => ':date · :status',
            'label' => 'Mijn afspraken',
        ],
        'reviews' => [
            'title' => '{1} :count product wacht op uw beoordeling|[2,*] :count producten wachten op uw beoordeling',
            'detail' => 'Uw ervaring helpt andere klanten.',
            'label' => 'Beoordelen',
        ],
        'returns' => [
            'title' => '{1} U hebt :count lopend retour|[2,*] U hebt :count lopende retouren',
            'detail' => 'Volg de status en terugbetaling op de retourpagina.',
            'label' => 'Mijn retouren',
        ],
        'service_requests' => [
            'title' => '{1} U hebt :count lopend serviceverzoek|[2,*] U hebt :count lopende serviceverzoeken',
            'detail' => 'Bekijk de stand van zaken en reacties op de servicepagina.',
            'label' => 'Mijn serviceverzoeken',
        ],
    ],
    'active_order' => [
        'title' => 'Waar is mijn bestelling?',
        'empty' => 'Er is op dit moment geen bestelling onderweg.',
        'status' => 'Status',
        'carrier' => 'Trackingnr.',
        'details' => 'Bestelgegevens',
    ],
    'recent_orders' => [
        'title' => 'Laatste bestellingen',
        'all' => 'Alle bestellingen bekijken',
    ],
    'profile' => [
        'progress' => ':done van de :total stappen zijn klaar.',
        'done' => 'Klaar',
        'complete' => 'Aanvullen',
        'benefit' => [
            'name' => 'Uw bestellingen en documenten krijgen de juiste naam.',
            'email' => 'Bestelnieuws en wachtwoordherstel bereiken u veilig.',
            'phone' => 'Log in met uw telefoon en blijf bereikbaar voor de levering.',
            'phone_saved' => 'Zo bereiken we u makkelijk over levering en montage.',
            'address' => 'Bij uw volgende bestelling hoeft u geen adres te typen.',
            'consent' => 'U bepaalt hoe u van ons wilt horen.',
        ],
        'title' => 'Maak uw account compleet',
        'percent' => 'Uw account is :percent% compleet',
        'missing' => [
            'phone_saved' => 'Voeg uw telefoonnummer toe',
            'name' => 'Voeg uw voor- en achternaam toe',
            'email' => 'Bevestig uw e-mailadres',
            'phone' => 'Bevestig uw telefoonnummer',
            'address' => 'Sla een afleveradres op',
            'consent' => 'Sla uw voorkeur voor e-mail en sms op',
        ],
    ],
    'help' => [
        'whatsapp_name' => 'WhatsApp',
        'phone' => 'Telefoon',
        'email' => 'E-mail',
        'hours' => 'Openingstijden',
        'title' => 'Hulp nodig?',
        'subtitle' => 'Neem contact op over inmeten, bestellingen of montage.',
        'whatsapp' => 'Stuur ons een WhatsApp-bericht',
    ],
    'quick' => [
        'windows' => 'Mijn ramen',
        'title' => 'Snelle acties',
        'shop' => 'Verder winkelen',
        'measure' => 'Opmeetafspraak maken',
        'orders' => 'Mijn bestellingen',
        'return' => 'Retour aanvragen',
        'service' => 'Serviceverzoek',
        'invoices' => 'Mijn facturen',
        'addresses' => 'Mijn adressen',
    ],
    'arrivals' => [
        'title' => 'Nieuw binnen',
        'subtitle' => 'De nieuwste toevoegingen aan de collectie.',
    ],
];
