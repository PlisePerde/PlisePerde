<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Widgets;

use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Services\Catalog\ClaimAdvice;
use App\Services\Catalog\ProductReadiness;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;

/**
 * "Ready to publish?" above an unpublished product. A component of its own, so typing in the form does not judge the saved
 * product again on every change (docs/06-panels/blueprints/admin-catalog.md, AI-05).
 */
final class ProductReadinessWidget extends Widget
{
    #[\Override]
    protected string $view = 'filament.widgets.product-readiness';

    #[\Override]
    protected int|string|array $columnSpan = 'full';

    #[\Override]
    protected static bool $isLazy = false;

    #[Locked]
    public ?Product $record = null;

    /**
     * @return array{reasons: list<string>|null, advice: list<string>}
     */
    protected function getViewData(): array
    {
        $record = $this->record;
        abort_unless($record instanceof Product && (bool) Auth::user()?->can('view', $record), 403);

        // A published product is no longer judged for publication; its claims are still worth a look.
        return ['reasons' => $record->status === PublicationStatus::Published ? null : app(ProductReadiness::class)->of($record), 'advice' => app(ClaimAdvice::class)->for($record)];
    }
}
