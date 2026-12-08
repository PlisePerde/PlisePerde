<?php

declare(strict_types=1);

namespace App\Services\Database;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * A relation read inside a loop is a hidden query per row (CODE-40). Outside production it fails loudly; a live shop keeps
 * answering and writes a warning instead, so the slip is found without breaking a page.
 */
final class LazyLoadingPolicy
{
    public function register(bool $production): void
    {
        Model::preventLazyLoading();
        Model::handleLazyLoadingViolationUsing($production
            ? static function (Model $model, string $relation): void {
                Log::warning('Lazy loading violation.', ['model' => $model::class, 'relation' => $relation]);
            }
            : null);
    }
}
