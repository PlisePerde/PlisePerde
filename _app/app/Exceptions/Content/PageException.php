<?php

declare(strict_types=1);

namespace App\Exceptions\Content;

use RuntimeException;

/**
 * Why a page could not be saved; `reason` is the key of the staff-facing message (`admin.pages.errors.{reason}`).
 */
final class PageException extends RuntimeException
{
    private function __construct(public readonly string $reason, public readonly ?string $locale = null)
    {
        parent::__construct('Page not saved: '.$reason);
    }

    public static function titleRequired(string $locale): self
    {
        return new self('title_required', $locale);
    }

    public static function nothingReady(): self
    {
        return new self('nothing_ready');
    }

    public static function slugRequired(string $locale): self
    {
        return new self('slug_required', $locale);
    }

    public static function slugRefused(string $locale): self
    {
        return new self('slug_refused', $locale);
    }

    public static function futureDate(): self
    {
        return new self('future_date');
    }

    public static function revisionMissing(): self
    {
        return new self('revision_missing');
    }

    public static function changedElsewhere(): self
    {
        return new self('changed_elsewhere');
    }

    /**
     * A service region row that cannot be kept (spec 080); `$reason` is one of the `region_*` message keys.
     */
    public static function region(string $reason): self
    {
        return new self($reason);
    }

    /**
     * A usage area row that cannot be kept (spec 081); `$reason` is one of the `usage_*` message keys.
     */
    public static function usageArea(string $reason): self
    {
        return new self($reason);
    }

    /**
     * A service row that cannot be kept (spec 082); `$reason` is one of the `offering_*` message keys.
     */
    public static function serviceOffering(string $reason): self
    {
        return new self($reason);
    }

    /**
     * A brand row that cannot be kept (spec 083); `$reason` is one of the `brand_*` message keys.
     */
    public static function brand(string $reason): self
    {
        return new self($reason);
    }

    /**
     * A mounting row that cannot be kept (spec 084).
     */
    public static function mounting(string $reason): self
    {
        return new self($reason);
    }

    /**
     * A catalogue row that cannot be kept (spec 085).
     */
    public static function catalog(string $reason): self
    {
        return new self($reason);
    }

    public static function tooLarge(string $locale): self
    {
        return new self('too_large', $locale);
    }
}
