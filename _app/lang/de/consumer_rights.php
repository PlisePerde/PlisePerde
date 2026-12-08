<?php

declare(strict_types=1);

return [
    'late_delivery' => [
        'title' => 'Zustimmung zur späteren Lieferung',
        'consent' => 'Der voraussichtliche Liefertermin (:date) liegt nach der Höchstlieferfrist von :days Tagen. Ich stimme gesondert zu, meine Bestellung zu diesem Termin zu erhalten.',
        'required' => 'Der voraussichtliche Liefertermin liegt nach der Höchstlieferfrist. Bitte stimmen Sie diesem Termin gesondert zu, um fortzufahren.',
    ],
    'service_early_start' => [
        'title' => 'Frühzeitiger Beginn der Dienstleistung',
        'consent' => 'Ich verlange ausdrücklich, dass die Mess- und Montageleistung vor Ablauf der Widerrufsfrist beginnt. Wenn ich widerrufe, erkenne ich an, dass ich den bereits erbrachten Teil der Leistung bezahle.',
    ],
    'import_charges' => [
        'customer' => 'Bei Lieferungen ins Ausland sind Zölle, Einfuhrabgaben und Abfertigungsgebühren, die in Ihrem Land anfallen können, nicht im angezeigten Gesamtbetrag enthalten; fallen sie an, tragen Sie sie.',
        'seller' => 'Bei Lieferungen ins Ausland trägt der Verkäufer Zölle, Einfuhrabgaben und Abfertigungsgebühren, die in Ihrem Land anfallen können; von Ihnen wird kein Aufpreis verlangt.',
    ],
    'proof' => [
        'reference' => 'Versanddienstleister und Sendungsnummer',
        'hint' => 'Wenn Sie die Ware bereits abgeschickt haben, teilen Sie uns dies hier mit; beim Widerruf kann die Erstattung dann erfolgen, ohne auf den Eingang der Ware zu warten.',
        'send' => 'Versandnachweis übermitteln',
        'saved' => 'Ihre Versandangaben wurden gespeichert.',
        'recorded' => 'Von Ihnen gemeldete Sendung: :reference',
    ],
];
