<?php

declare(strict_types=1);

/*
 * The tamper evident copy of the audit log that leaves the server, and the staff export (DB-04, ADR 0321). The copy goes to the
 * offsite places the backups already use (`backup.destinations` other than `local`, and Google Drive while `backup.drive_enabled`
 * is on with its credentials), encrypted with `backup.archive_password`; without both an offsite place and the password nothing
 * happens.
 */
return [
    // Entries younger than this are left for the next run, so one written by a still open transaction is not skipped over.
    'lag_minutes' => 15,
    // Entries in one segment at most, and segments one run writes at most.
    'segment_rows' => 20000,
    'segments_per_run' => 20,
    // Folder on an offsite disk.
    'folder' => 'audit',
    // Rows one staff export holds at most.
    'export_row_limit' => 20000,
];
