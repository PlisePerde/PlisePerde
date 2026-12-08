<?php

declare(strict_types=1);

/*
 * Fallbacks for document settings that have no value yet (settings-reference.md, Q-39): used only until
 * the document settings are set in the panel.
 */
return [
    // Memory floor a PDF render raises the PHP limit to (font subsetting and SVG logos exceed the 128M default).
    'pdf_memory_limit' => env('DOCUMENTS_PDF_MEMORY_LIMIT', '512M'),

    // Most invoices one bulk download takes, and where its ZIP and PDFs are written while it is built: inside the application's own private storage, not the shared system temp directory.
    'bulk_max_items' => 50,
    'bulk_temp_directory' => storage_path('app/private/bulk'),

    // How a destination country writes an address on a label (`countries.address_format_key`); empty parts are left out.
    'address_formats' => [
        'tr' => ['{line1}', '{line2}', '{neighbourhood} {district} / {province}', '{postal} {country}'],
        'generic' => ['{line1}', '{line2}', '{neighbourhood}', '{postal} {district}', '{province}', '{country}'],
    ],

    // Lifetime in days of the signed link in a document's QR code, per document type; `default` covers the rest (DOK-20, Q-39).
    'qr_link_ttl_days' => [
        'default' => 365,
        'order_summary' => 365,
        // The certificate is kept for the whole warranty: its QR opens the service request path (IAD-69).
        'warranty_certificate' => 1825,
    ],
];
