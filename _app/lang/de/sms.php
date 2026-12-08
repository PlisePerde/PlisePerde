<?php

declare(strict_types=1);

return [
    'order_shipped' => ':brand: Ihre Bestellung :number wurde versandt. Sendungsverfolgung: :link',
    'order_delivered' => ':brand: Ihre Bestellung :number wurde zugestellt. Vielen Dank für Ihr Vertrauen.',
    'bank_transfer_reminder' => ':brand: Wir warten noch auf Ihre Überweisung über :amount für Bestellung :number. IBAN: :iban. Zahlbar bis :due. Bitte geben Sie die Bestellnummer als Verwendungszweck an.',
    'appointment_reminder' => ':brand: Ihr Termin ist am :when. Wir freuen uns auf Sie.',
    'abandoned_cart' => ':brand: Ihr Warenkorb wartet: :link Abmelden: :stop',
    'abandoned_cart_code' => ':brand: Ihr Warenkorb wartet, Ihr Rabattcode über :value: :code (gültig bis :until, einmalig): :link Abmelden: :stop',
    'order_received' => ':brand: Ihre Bestellung :number ist eingegangen. Verfolgen: :link',
    'payment_link' => ':brand: Die Bestellung :number können Sie hier per Karte bezahlen: :link',
    'order_cancelled' => ':brand: Ihre Bestellung :number wurde storniert. Details: :link',
    'bank_transfer_instructions' => ':brand: Bitte überweisen Sie :amount für die Bestellung :number. IBAN: :iban. Verwendungszweck: Bestellnummer.',
    'bank_transfer_expired' => ':brand: Die Bestellung :number wurde storniert, weil die Zahlungsfrist abgelaufen ist. Details: :link',
    'appointment_status' => ':brand: Ihr Termin wurde :status. Datum: :when',
    'appointment_states' => ['confirmed' => 'bestätigt', 'rescheduled' => 'verlegt', 'cancelled' => 'abgesagt'],
    'order_in_production' => ':brand: Ihre Bestellung :number ist jetzt in Produktion. Details: :link',
    'payment_failed' => ':brand: Die Zahlung für Ihre Bestellung :number konnte nicht abgebucht werden. Erneut versuchen: :link',
    'delivery_date_changed' => ':brand: Der Liefertermin Ihrer Bestellung :number ist jetzt der :date. Details: :link',
    'return_status' => ':brand: Ihre Rücksendeanfrage zur Bestellung :number: :status. Details: :link',
    'return_states' => ['requested' => 'eingegangen', 'info_requested' => 'weitere Angaben erforderlich', 'approved' => 'genehmigt', 'awaiting_shipment' => 'wir warten auf Ihr Paket', 'received' => 'Ihr Paket ist bei uns eingetroffen', 'rejected' => 'abgelehnt', 'exchanged' => 'Umtausch abgeschlossen', 'cancelled_by_customer' => 'storniert'],
];
