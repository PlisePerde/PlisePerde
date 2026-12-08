<?php

declare(strict_types=1);

namespace App\Services\Settings;

/**
 * How an array-typed setting is edited in the panel; Json is the fallback for nested structures.
 */
enum ArrayFieldKind
{
    case Json;
    case LocalizedText;
    case LocalizedLongText;
    case IntList;
    case StringList;
    case IntMap;
    case StringMap;
    case BoolMap;
    case Structured;
}
