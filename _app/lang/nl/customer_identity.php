<?php

declare(strict_types=1);

return [
    'dealer_prefix_invalid' => 'Het voorvoegsel mag alleen de hoofdletters A tot en met Z bevatten.',
    'sms_code_off' => 'Codes per sms staan op dit moment uit. Vul uw e-mailadres in.',
    'sign_in_throttled' => 'Te veel pogingen. Probeer het over :seconds seconden opnieuw.',
    'reset_throttled' => 'Te veel verzoeken. Probeer het over :seconds seconden opnieuw.',
    'password_confirm_blocked' => 'Te veel onjuiste pogingen. Probeer het later opnieuw.',
    'password_confirm_wrong' => 'Het huidige wachtwoord is onjuist.',
    'phone_not_mobile' => 'Vul een mobiel nummer in dat sms-berichten kan ontvangen.',
    'profile' => [
        'language' => 'Voorkeurstaal',
        'language_help' => 'E-mails en documenten worden in deze taal verzonden.',
        'pending_email' => 'Uw huidige adres blijft geldig totdat u de naar :email gestuurde code invoert.',
        'pending_phone' => 'Uw huidige nummer blijft geldig totdat u de naar :phone gestuurde code invoert.',
        'send_email_code' => 'Code naar het nieuwe e-mailadres sturen',
        'confirm_email' => 'Nieuw e-mailadres bevestigen',
        'cancel_pending' => 'Openstaande wijziging annuleren',
        'pending_cancelled' => 'De openstaande wijziging is geannuleerd.',
        'email_code_sent' => 'Er is een verificatiecode naar uw nieuwe e-mailadres gestuurd.',
        'email_changed' => 'Uw e-mailadres is gewijzigd.',
        'phone_waiting' => 'Uw huidige nummer blijft geldig totdat het nieuwe is geverifieerd.',
        'consent_whatsapp' => 'Ik wil aanbiedingen en nieuws via WhatsApp ontvangen',
    ],
    'register' => [
        'privacy_notice' => 'Hoe uw persoonsgegevens worden verwerkt, leest u in: <a href=":url" target="_blank" rel="noopener" class="underline">:name</a>.',
    ],
    'security' => [
        'other_devices' => 'Op andere apparaten uitloggen',
        'other_devices_help' => 'Alle sessies behalve deze worden beëindigd. Bevestig met uw huidige wachtwoord of een code die u per e-mail ontvangt.',
        'send_code' => 'Code naar mijn e-mail sturen',
        'code_sent' => 'Er is een code naar uw e-mailadres gestuurd.',
        'code_failed' => 'De code kon niet worden verzonden. Probeer het zo meteen opnieuw.',
        'code_invalid' => 'De code is onjuist of verlopen.',
        'code' => 'E-mailcode',
        'other_devices_done' => 'De sessies op andere apparaten zijn beëindigd.',
    ],
    'reset_link_expired' => 'De herstellink is verlopen of ongeldig. Vraag een nieuwe link aan.',
    'notice' => [
        'button' => 'Accountbeveiliging bekijken',
        'password' => [
            'subject' => 'Uw wachtwoord is gewijzigd',
            'body' => 'Het wachtwoord van uw account is gewijzigd. Hebt u dit niet gedaan, stel het dan meteen opnieuw in en neem contact met ons op.',
        ],
        'email' => [
            'subject' => 'Uw e-mailadres is gewijzigd',
            'body' => 'Het e-mailadres van uw account is gewijzigd. Hebt u dit niet gedaan, neem dan meteen contact met ons op.',
        ],
        'phone' => [
            'subject' => 'Uw telefoonnummer is gewijzigd',
            'body' => 'Het telefoonnummer van uw account is gewijzigd. Hebt u dit niet gedaan, wijzig dan meteen uw wachtwoord en neem contact met ons op.',
        ],
    ],
    'erased' => [
        'subject' => 'Uw account is verwijderd',
        'body' => 'Op uw verzoek is uw account verwijderd en zijn uw persoonsgegevens geanonimiseerd. Bestel- en factuurgegevens die wettelijk bewaard moeten worden, blijven tot het einde van de bewaartermijn behouden.',
    ],
    'address' => [
        'country' => 'Land',
        'region' => 'Staat / regio',
        'city' => 'Plaats',
        'postal_invalid' => 'De postcode past niet bij het formaat van het gekozen land.',
        'service_area' => 'Montage en inmeten mogelijk',
    ],
    'orders' => [
        'status_filter' => 'Status',
    ],
    'returns' => [
        'refund_done' => ':amount (uitbetaald)',
        'refund_pending' => ':amount (in behandeling)',
        'refund' => 'Terugbetaling',
    ],
    'guest_checkout_disabled' => 'Log in of registreer om te bestellen.',
    'group_changed' => 'Uw klantengroep is gewijzigd; de prijzen in uw winkelwagen zijn bijgewerkt. Controleer het nieuwe totaal.',
];
