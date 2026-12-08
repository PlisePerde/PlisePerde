<?php

declare(strict_types=1);

namespace App\Services\Legal;

/**
 * The approver text that marks a legal version published without a lawyer's approval. The seeder writes it and the
 * launch check reads it, so the go-live gate cannot drift from the text that is stored.
 */
final class PlaceholderApproval
{
    public const string APPROVER = 'Onaysız yer tutucu';

    /** The part of {@see self::APPROVER} the launch check matches on (`approver_name like PREFIX%`). */
    public const string PREFIX = 'Onaysız';
}
