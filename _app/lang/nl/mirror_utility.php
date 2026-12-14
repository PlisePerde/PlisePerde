<?php

declare(strict_types=1);

/*
| Texts of the Markdown mirrors of the public utility pages (cart, search, sign-in …): id => title and lines; the first line is the
| purpose, the rest are what the visitor can do. Nothing here is per-visitor data (AI-04, AI-08).
*/
return [
    'cart' => [
        'title' => 'Winkelwagen',
        'lines' => [
            'De winkelwagen verzamelt vóór het bestellen de toegevoegde producten met hun maten. De inhoud is privé voor de bezoeker en wordt in deze spiegel niet getoond.',
            'Bekijk maat, aantal en prijs van elk toegevoegd product.',
            'Wijzig een aantal of verwijder een product.',
            'Ga naar het afrekenen wanneer u klaar bent.',
        ],
    ],
    'checkout' => [
        'title' => 'Afrekenen',
        'lines' => [
            'Bij het afrekenen wordt de winkelwagen een bestelling. U kunt als gast bestellen zonder account; persoonlijke gegevens zijn alleen zichtbaar in de eigen sessie van de bezoeker.',
            'Vul uw contactgegevens en bezorgadres in.',
            'Vul de factuurgegevens in en kies een betaalmethode.',
            'Accepteer de wettelijke bevestigingen en rond de bestelling af.',
        ],
    ],
    'compare' => [
        'title' => 'Producten vergelijken',
        'lines' => [
            'De vergelijkpagina toont de gekozen producten naast elkaar, kenmerk voor kenmerk. De selectie is privé voor de bezoeker.',
            'Voeg producten toe met de vergelijkknop op product- en categoriepagina’s.',
            'Bekijk de verschillen in prijs, stof en eigenschappen.',
        ],
    ],
    'favorites' => [
        'title' => 'Favorieten',
        'lines' => [
            'De favorietenpagina somt de producten op die u mooi vond, zodat u er later naar terugkeert. De lijst is privé voor de bezoeker.',
            'Voeg een product toe met het hartje op de kaart.',
            'Open hier een product of verwijder het uit uw favorieten.',
        ],
    ],
    'search' => [
        'title' => 'Zoeken',
        'lines' => [
            'Zoeken zoekt een woord in producten, categorieën en gidsartikelen en toont al tijdens het typen suggesties.',
            'Typ het gezochte woord in het zoekveld.',
            'Open een product, categorie of artikel uit de resultaten.',
        ],
    ],
    'order_lookup' => [
        'title' => 'Bestelling opzoeken',
        'lines' => [
            'Met het opzoeken van een bestelling ziet u de status van uw bestelling zonder account. Bestelgegevens worden in deze spiegel niet getoond.',
            'Vul de gegevens uit uw orderbevestiging in.',
            'Bekijk de status en voortgang van de bestelling.',
        ],
    ],
    'privacy_request' => [
        'title' => 'Verzoek persoonsgegevens',
        'lines' => [
            'Deze pagina is het formulier om uw rechten op uw persoonsgegevens uit te oefenen, zoals inzage, rectificatie of verwijdering.',
            'Kies het soort verzoek en vul uw contactgegevens in.',
            'Uw verzoek wordt ontvangen en na verificatie van uw identiteit binnen de wettelijke termijn beantwoord.',
        ],
    ],
    'review_access' => [
        'title' => 'Beoordeling schrijven',
        'lines' => [
            'Op deze pagina beoordeelt u een product dat u hebt gekocht.',
            'Vul de gegevens in die u over uw bestelling hebt ontvangen.',
            'Na verificatie komt u bij het beoordelingsformulier.',
        ],
    ],
    'cookie_preferences' => [
        'title' => 'Cookievoorkeuren',
        'lines' => [
            'Op deze pagina kiest u welke groepen cookies de site mag gebruiken. Noodzakelijke cookies zijn nodig om de site te laten werken.',
            'Zet elke groep cookies afzonderlijk aan of uit.',
            'U kunt uw keuze op elk moment op deze pagina wijzigen.',
        ],
    ],
    'finder' => [
        'title' => 'Welk plisségordijn past bij mij',
        'lines' => [
            'Deze pagina helpt u met enkele vragen het plisségordijn te vinden dat bij uw wensen past.',
            'Kies de ruimte, uw behoefte aan licht en uw wens voor privacy.',
            'Passende producten worden voorgesteld; vul een maat in om direct de prijs te zien.',
        ],
    ],
    'samples' => [
        'title' => 'Stofstalen',
        'lines' => [
            'Op deze pagina vraagt u stofstalen aan om ze vóór aankoop thuis te bekijken.',
            'Kies de gewenste stoffen en kleuren.',
            'Vul uw bezorggegevens in en verstuur de aanvraag.',
        ],
    ],
    'version_history' => [
        'title' => 'Versiegeschiedenis',
        'lines' => [
            'Deze pagina toont de versiewijzigingen van de site.',
        ],
    ],
    'auth_login' => [
        'title' => 'Inloggen',
        'lines' => [
            'De inlogpagina brengt u met uw e-mailadres en wachtwoord naar uw klantaccount. Het account toont uw bestellingen, adressen, afspraken en facturen.',
            'Vul uw e-mailadres en wachtwoord in.',
            'Bent u uw wachtwoord vergeten, gebruik dan de pagina om het te herstellen.',
        ],
    ],
    'auth_register' => [
        'title' => 'Registreren',
        'lines' => [
            'Met registreren maakt u een klantaccount aan. Een account is niet verplicht; u kunt ook als gast bestellen.',
            'Vul uw naam, e-mailadres en een wachtwoord in.',
            'Met een account beheert u bestellingen en adressen op één plek.',
        ],
    ],
    'auth_password_reset_request' => [
        'title' => 'Wachtwoord vergeten',
        'lines' => [
            'Bent u uw wachtwoord vergeten, dan stuurt deze pagina u per e-mail een link om een nieuw wachtwoord in te stellen.',
            'Vul het e-mailadres van uw account in.',
            'Stel met de link in de e-mail een nieuw wachtwoord in.',
        ],
    ],
];
