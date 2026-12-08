<?php

declare(strict_types=1);

/*
| Personal data rights (docs/03-domain/customers-auth.md MUS-82…MUS-90). Technical constants only; retention periods that depend
| on a legal decision live in docs/04-database/data-retention.md and stay switched off until confirmed (Q-67).
*/
return [
    // Years after the relationship ended before a supplier's contact person is removed (ADR-0175, TTK article 82).
    'supplier_contact_retention_years' => 10,

    // Private disk (config/filesystems.php) that holds the export files; the folder below is dedicated to them and nothing else may be kept there.
    'export_disk' => 'local',

    // Private disk folder of the export files.
    'export_directory' => 'privacy-exports',

    // Rotates the key of the address / user-agent digests (RequestDigest, ADR 0150); empty keeps the digests already stored valid.
    'digest_key_version' => '',

    // Download address of an export file, one slug per language: "/{slug}/{token}/" (Turkish) or "/{locale}/{slug}/{token}/" (URL-70).
    'download_slugs' => ['tr' => 'kisisel-veri-indir', 'en' => 'download-personal-data', 'de' => 'persoenliche-daten-herunterladen', 'fr' => 'telecharger-donnees-personnelles', 'nl' => 'persoonsgegevens-downloaden'],

    // How many export files a member may hold at once; a new request while at the limit is refused (abuse guard).
    'max_exports_per_user' => 3,
];
