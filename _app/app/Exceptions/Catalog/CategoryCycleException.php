<?php

declare(strict_types=1);

namespace App\Exceptions\Catalog;

use RuntimeException;

final class CategoryCycleException extends RuntimeException
{
    public static function for(int $categoryId, int $parentId): self
    {
        return new self("Category {$categoryId} cannot be moved under its own descendant {$parentId}.");
    }
}
