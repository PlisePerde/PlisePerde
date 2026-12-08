<?php

declare(strict_types=1);

namespace App\Filament;

/**
 * The ids the panel providers register their panels under; code that builds a panel URL or looks a panel up names it here
 * instead of spelling the id again.
 */
final class PanelIds
{
    public const string ADMIN = 'admin';
}
