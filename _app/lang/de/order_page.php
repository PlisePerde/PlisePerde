<?php

declare(strict_types=1);

// The order page in every state and the checkout note for a cart that changed.
return [
    'derived' => [
        'partially_shipped' => 'Teilweise versendet',
        'refunded' => 'Erstattet',
        'partially_refunded' => 'Teilweise erstattet',
        'refund_pending' => 'Erstattung ausstehend',
        'deposit_received' => 'Anzahlung erhalten',
        'payment_expired' => 'Abgelaufen',
    ],
    'payment_state' => [
        'awaiting' => 'Zahlung ausstehend',
        'on_delivery' => 'Zahlung bei Lieferung',
        'received' => 'Zahlung erhalten',
        'failed' => 'Zahlung fehlgeschlagen',
        'checking' => 'Zahlung wird geprüft',
        'refunded' => 'Erstattet',
        'partially_refunded' => 'Teilweise erstattet',
    ],
    'failures' => [
        'declined' => 'Ihre Zahlung wurde nicht genehmigt. Prüfen Sie Ihre Kartendaten und versuchen Sie es erneut, verwenden Sie eine andere Karte oder bezahlen Sie per Überweisung.',
        'session_lost' => 'Das Zahlungsformular wurde geschlossen, bevor es abgeschlossen war. Sie können die Zahlung erneut starten.',
        'not_found_at_provider' => 'Beim Zahlungsanbieter liegt keine Zahlung vor. Sie können die Zahlung erneut starten.',
        'amount_mismatch' => 'Der eingezogene Betrag stimmte nicht mit der Bestellsumme überein; er wird erstattet.',
    ],
    'checking' => 'Ihre Zahlung wird geprüft. Bitte zahlen Sie nicht erneut, bis das Ergebnis feststeht; Sie sehen es auf dieser Seite und per E-Mail.',
    'cancel_reason_label' => 'Grund der Stornierung',
    'cancel_reasons' => [
        'payment_expired' => 'Die Zahlungsfrist ist abgelaufen',
        'customer_cancelled' => 'Sie haben die Bestellung storniert',
        'customer_edit' => 'Sie haben die Bestellung storniert, um sie zu ändern',
        'customer_request_approved' => 'Ihr Stornierungswunsch wurde bestätigt',
        'cod_refused' => 'Die Lieferung wurde nicht angenommen',
        'consent_withdrawn' => 'Die Einwilligung wurde widerrufen',
        'shop' => 'Vom Shop storniert',
    ],
    'refund' => ':amount erstattet (:date)',
    'production' => 'Vorbereitungsschritte',
    'card' => [
        'pending' => 'Die Zahlung ist noch nicht abgeschlossen.',
    ],
    'countdown' => [
        'label' => 'Verbleibende Zeit',
        'expired' => 'Die Zeit ist abgelaufen',
    ],
    'transfer' => [
        'amount' => 'Betrag',
        'reference' => 'Verwendungszweck',
        'copy' => 'Kopieren',
        'copied' => 'Kopiert',
        'whatsapp' => 'Beleg per WhatsApp senden',
        'title' => 'Überweisungsdaten',
        'amount_due' => 'Zu zahlender Betrag',
        'whatsapp_message' => 'Hier ist der Zahlungsbeleg zu meiner Bestellung :number.',
    ],
    'last_movement' => 'Letzte Meldung: :date',
    'after_sales' => 'Für eine Rückgabe oder Serviceanfrage nutzen Sie die Kontaktmöglichkeiten unten oder erstellen Sie eine Anfrage in Ihrem Konto.',
    'reorder_title' => 'Erneut Bestellen',
    'reorder_unavailable' => ':name ist nicht mehr im Verkauf.',
    'summary' => [
        'title' => 'Bestellübersicht',
        'date' => 'Bestelldatum',
        'quantity' => 'Anzahl: :count',
        'contact' => 'Kontakt',
        'payment_methods' => [
            'card' => 'Debit- oder Kreditkarte',
            'bank_transfer' => 'Überweisung',
            'cash_on_delivery' => 'Zahlung bei Lieferung',
        ],
        'totals' => [
            'subtotal' => 'Zwischensumme',
            'discount' => 'Rabatt',
            'shipping' => 'Versand',
            'cash_on_delivery_fee' => 'Nachnahmegebühr',
            'tax' => 'Enthaltene MwSt.',
            'total' => 'Gesamtsumme',
        ],
        'addresses' => [
            'shipping' => 'Lieferadresse',
            'billing' => 'Rechnungsadresse',
            'shipping_billing' => 'Liefer- und Rechnungsadresse',
        ],
    ],
    'delivered_on' => 'Zugestellt am :date',
    'checkout' => [
        'cod_products' => 'Für einige Artikel in Ihrem Warenkorb ist keine Zahlung per Nachnahme möglich.',
        'payment_region' => 'Diese Zahlungsart wird in Ihrer Region nicht angeboten. Bitte wählen Sie eine andere.',
    ],
];
