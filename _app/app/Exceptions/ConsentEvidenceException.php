<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A permission a staff member may not record: without proof, address or a published permission text there is no valid consent.
 */
final class ConsentEvidenceException extends RuntimeException
{
    public static function channel(): self
    {
        return new self((string) __('admin_consent.errors.channel'));
    }

    public static function evidenceMissing(): self
    {
        return new self((string) __('admin_consent.errors.evidence_missing'));
    }

    public static function noAddress(): self
    {
        return new self((string) __('admin_consent.errors.no_address'));
    }

    public static function noPublishedText(): self
    {
        return new self((string) __('admin_consent.errors.no_published_text'));
    }
}
