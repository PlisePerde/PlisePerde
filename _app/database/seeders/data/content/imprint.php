<?php

declare(strict_types=1);

/*
| The imprint built from the settings: only placeholders, so no business detail is typed. A line whose detail is empty is left out.
| It replaces the lorem ipsum stand-in and keeps the "not approved by a lawyer" mark, so the launch check still asks for the lawyer.
*/
return [
    'tr' => "Bu sayfa, {site.url} adresindeki {site.name} internet sitesini işleten satıcının tanıtıcı bilgilerini içerir.\n\nTicaret unvanı: {seller.title}\nAdres: {seller.address}\nTelefon: {seller.phone}\nE-posta: {seller.email}\nVergi dairesi: {seller.tax_office}\nVergi numarası: {seller.tax_number}\nMERSİS numarası: {seller.mersis}\nTicaret sicil numarası: {seller.trade_registry}\nKEP adresi: {seller.kep}\n\nSorularınız için yukarıdaki telefon numarasından veya e-posta adresinden bize ulaşabilirsiniz.",
    'en' => "This page identifies the seller who runs the {site.name} website at {site.url}.\n\nCompany name: {seller.title}\nAddress: {seller.address}\nPhone: {seller.phone}\nEmail: {seller.email}\nTax office: {seller.tax_office}\nTax number: {seller.tax_number}\nMERSIS number: {seller.mersis}\nTrade registry number: {seller.trade_registry}\nRegistered e-mail (KEP): {seller.kep}\n\nIf you have questions, you can reach us at the phone number or email address above.",
    'de' => "Diese Seite enthält die Anbieterangaben zur Website {site.name} unter {site.url}.\n\nFirmenname: {seller.title}\nAnschrift: {seller.address}\nTelefon: {seller.phone}\nE-Mail: {seller.email}\nFinanzamt: {seller.tax_office}\nSteuernummer: {seller.tax_number}\nMERSIS-Nummer: {seller.mersis}\nHandelsregisternummer: {seller.trade_registry}\nRegistrierte E-Mail (KEP): {seller.kep}\n\nBei Fragen erreichen Sie uns unter der oben genannten Telefonnummer oder E-Mail-Adresse.",
    'fr' => "Cette page identifie le vendeur qui exploite le site {site.name} à l’adresse {site.url}.\n\nRaison sociale : {seller.title}\nAdresse : {seller.address}\nTéléphone : {seller.phone}\nE-mail : {seller.email}\nCentre des impôts : {seller.tax_office}\nNuméro fiscal : {seller.tax_number}\nNuméro MERSIS : {seller.mersis}\nNuméro au registre du commerce : {seller.trade_registry}\nE-mail recommandé (KEP) : {seller.kep}\n\nPour toute question, joignez-nous au numéro de téléphone ou à l’adresse e-mail ci-dessus.",
    'nl' => "Deze pagina bevat de gegevens van de verkoper die de website {site.name} op {site.url} beheert.\n\nBedrijfsnaam: {seller.title}\nAdres: {seller.address}\nTelefoon: {seller.phone}\nE-mail: {seller.email}\nBelastingkantoor: {seller.tax_office}\nBelastingnummer: {seller.tax_number}\nMERSIS-nummer: {seller.mersis}\nHandelsregisternummer: {seller.trade_registry}\nGeregistreerd e-mailadres (KEP): {seller.kep}\n\nMet vragen bereikt u ons via bovenstaand telefoonnummer of e-mailadres.",
];
