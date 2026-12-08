<?php

declare(strict_types=1);

namespace App\ValueObjects;

use App\Models\Redirect;

/**
 * Where one request path leads: 301 or 302 with a site-relative target, or 410 without one. `$record` is the stored redirect whose
 * hit counter the visit belongs to, when there is one.
 */
final readonly class ResolvedRedirect
{
    public const int GONE = 410;

    public function __construct(public int $status, public ?string $targetPath, public ?Redirect $record = null) {}

    public static function gone(?Redirect $record = null): self
    {
        return new self(self::GONE, null, $record);
    }

    public function isGone(): bool
    {
        return $this->status === self::GONE;
    }
}
