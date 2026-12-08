<?php

declare(strict_types=1);

namespace App\Enums;

enum DimensionAxis: string
{
    case Width = 'width';
    case Height = 'height';
    case Area = 'area';
}
