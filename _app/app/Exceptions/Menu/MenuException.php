<?php

declare(strict_types=1);

namespace App\Exceptions\Menu;

use RuntimeException;

/**
 * Why a menu could not be saved; `reason` is the key of the staff-facing message (`admin.menus.errors.{reason}`).
 */
final class MenuException extends RuntimeException
{
    private function __construct(public readonly string $reason, public readonly ?int $position = null, public readonly ?int $limit = null)
    {
        parent::__construct('Menu not saved: '.$reason);
    }

    public static function changedElsewhere(): self
    {
        return new self('changed_elsewhere');
    }

    public static function duplicate(): self
    {
        return new self('duplicate');
    }

    public static function tooManyItems(int $limit): self
    {
        return new self('too_many_items', limit: $limit);
    }

    public static function tooDeep(int $position, int $levels): self
    {
        return new self('too_deep', $position, $levels);
    }

    public static function childrenNotAllowed(int $position): self
    {
        return new self('children_not_allowed', $position);
    }

    public static function labelRequired(int $position, int $maxLength): self
    {
        return new self('label_required', $position, $maxLength);
    }

    public static function invalidKind(int $position): self
    {
        return new self('invalid_kind', $position);
    }

    public static function targetMissing(int $position): self
    {
        return new self('target_missing', $position);
    }

    public static function unsafeUrl(int $position): self
    {
        return new self('unsafe_url', $position);
    }

    public static function iconRequired(int $position): self
    {
        return new self('icon_required', $position);
    }
}
