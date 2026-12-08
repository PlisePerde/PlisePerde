<?php

declare(strict_types=1);

namespace App\Exceptions\Content;

use RuntimeException;

/**
 * Why a campaign area could not be saved; `reason` is the key of the staff-facing message (`home_content.admin.banner.errors.{reason}`).
 */
final class BannerException extends RuntimeException
{
    private function __construct(public readonly string $reason, public readonly ?string $locale = null)
    {
        parent::__construct('Banner not saved: '.$reason);
    }

    public static function titleRequired(string $locale): self
    {
        return new self('title_required', $locale);
    }

    public static function badPeriod(): self
    {
        return new self('bad_period');
    }

    public static function badLink(string $locale): self
    {
        return new self('bad_link', $locale);
    }
}
