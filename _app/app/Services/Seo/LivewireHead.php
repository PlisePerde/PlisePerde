<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Appearance\BrandColour;
use Livewire\Mechanisms\FrontendAssets\FrontendAssets;

/**
 * Livewire's start-up style block for the page head without the HTML comment Livewire prints in front of it: the page
 * source has no comments (code-standards CODE-72). The nonce'd style itself is the allowed Livewire start-up code.
 */
final class LivewireHead
{
    public static function styles(?string $nonce): string
    {
        // The progress bar of page changes wears the brand colour too (ADR-0765).
        config()->set('livewire.navigate.progress_bar_color', app(BrandColour::class)->primary());

        return (string) preg_replace('/<!--.*?-->\s*/s', '', FrontendAssets::styles(['nonce' => $nonce]));
    }

    /**
     * Livewire's script with its configuration block in front of it. A page that defines the configuration starts Livewire itself,
     * so the storefront starts it once the lead image is on screen (resources/js/livewire-start.js, ADR-0819) instead of in the
     * long task that would otherwise hold that image's first paint.
     */
    public static function scripts(?string $nonce): string
    {
        return FrontendAssets::scriptConfig(['nonce' => $nonce]).FrontendAssets::js(['nonce' => $nonce]);
    }
}
