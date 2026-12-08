<?php

declare(strict_types=1);

namespace App\Enums;

enum OptionRuleKind: string
{
    case Requires = 'requires';
    case Excludes = 'excludes';
    case DimensionMin = 'dimension_min';
    case DimensionMax = 'dimension_max';
    case VisibleWhen = 'visible_when';
}
