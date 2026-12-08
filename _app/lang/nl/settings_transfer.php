<?php

declare(strict_types=1);

return [
    'title' => 'Instellingen overdragen',
    'help_title' => 'Instellingen naar een andere installatie verplaatsen',
    'help' => 'Instellingen worden als JSON-bestand geëxporteerd en in een andere installatie geïmporteerd. Versleutelde waarden (sleutels, wachtwoorden) worden nooit naar het bestand geschreven; ze worden in de nieuwe installatie met de hand ingevoerd. Het bestand wordt vóór het importeren gecontroleerd; is één waarde ongeldig, dan verandert er geen instelling.',
    'import' => 'Importeren',
    'file' => 'Inhoud van het instellingenbestand',
    'file_hint' => 'Open het gedownloade JSON-bestand in een teksteditor en plak de inhoud hier.',
    'export' => 'Exporteren',
    'export_help' => 'Versleutelde waarden worden niet naar het bestand geschreven.',
    'groups' => 'Instellingengroepen',
    'groups_hint' => 'Als er geen is gekozen, worden alle groepen geëxporteerd.',
    'include_critical' => 'Kritieke instellingen meenemen',
    'include_critical_hint' => 'Het siteadres en het beheerpad worden naar het bestand geschreven. Standaard uit, zodat het adres van een andere site niet in deze installatie terechtkomt.',
    'confirm_critical' => 'Ook de sleutels toepassen die het siteadres of het beheerpad wijzigen: :keys',
    'critical_unconfirmed' => 'Voor de kritieke sleutels is een aparte bevestiging nodig.',
    'check' => 'Bestand controleren',
    'apply' => 'Wijzigingen toepassen',
    'apply_confirm' => 'Alle wijzigingen van het gecontroleerde bestand worden samen toegepast. Doorgaan?',
    'no_file' => 'Kies eerst een instellingenbestand.',
    'unreadable' => 'Het bestand kon niet worden gelezen of past niet bij het instellingenformaat van deze versie.',
    'report' => '{0} Geen enkele instelling in het bestand verandert (:ignored overgeslagen, :invalid ongeldig).|{1} 1 instelling verandert (:ignored overgeslagen, :invalid ongeldig).|[2,*] :count instellingen veranderen (:ignored overgeslagen, :invalid ongeldig).',
    'applied' => '{1} 1 instelling geïmporteerd.|[2,*] :count instellingen geïmporteerd.',
    'lists' => [
        'changes' => 'Instellingen die veranderen',
        'invalid' => 'Ongeldige waarden (geen enkele wordt toegepast)',
        'ignored' => 'Overgeslagen instellingen',
        'secrets' => 'Versleutelde waarden om met de hand in te voeren',
        'missing_files' => 'Bestanden die in deze installatie ontbreken',
    ],
];
