<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The orders a visitor may put the product reviews in (YRM-21). The page language always comes first (YRM-26).
 */
enum ReviewSort: string
{
    case Newest = 'newest';
    case Highest = 'highest';
    case Lowest = 'lowest';
    case WithPhotos = 'photos';
}
