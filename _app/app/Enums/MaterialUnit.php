<?php

declare(strict_types=1);

namespace App\Enums;

enum MaterialUnit: string
{
    case Millimetre = 'mm';
    case SquareMillimetre = 'mm2';
    case Piece = 'piece';
}
