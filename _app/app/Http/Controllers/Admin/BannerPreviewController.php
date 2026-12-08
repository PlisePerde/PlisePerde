<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\Banner;
use App\Models\User;
use App\Services\Localization\Locales;
use App\Services\Store\HomeCampaign;
use App\Settings\GeneralSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * `/{admin}/banner-preview/{publicId}/{locale}/`: one saved campaign drawn with the storefront component, never indexed
 * and never cached; the live home page is not touched (BQ-03).
 */
final readonly class BannerPreviewController
{
    public function __construct(private HomeCampaign $campaign, private Locales $locales, private GeneralSettings $general) {}

    public function __invoke(Request $request, string $publicId, string $locale): Response
    {
        $banner = Banner::findByPublicId($publicId);
        abort_if(! $banner instanceof Banner || ! in_array($locale, $this->locales->codes(), true), 404);
        $viewer = $request->user();
        abort_unless($viewer instanceof User && $viewer->can('view', $banner), 403);

        app()->setLocale($locale);
        $card = $this->campaign->preview($banner, $locale);
        abort_if($card === null, 404);

        return response()->view('admin.banner-preview', ['campaign' => $card, 'brand' => $this->general->brand_name])
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
