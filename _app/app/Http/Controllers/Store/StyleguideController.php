<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Data\Media\ResponsiveImage;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use App\Services\Store\ComponentProps;
use App\Services\Store\ComponentRegistry;
use App\Services\Store\DesignTokens;
use App\Services\Store\DtcgTokenExport;
use App\Services\Store\Preview\LivewireSamples;
use App\Services\Store\Preview\PreviewRegistry;
use App\Services\Store\Preview\SampleRecords;
use App\Services\Store\StoreIconInventory;
use App\Services\Store\StyleguidePages;
use App\ValueObjects\Money;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Local-only catalogue of every storefront component and its states (DS-20).
 */
final class StyleguideController
{
    public function __invoke(BaseCurrency $currency, DesignTokens $tokens, ComponentRegistry $components, StoreIconInventory $inventory, StyleguidePages $pages, PreviewRegistry $registry, ComponentProps $props, MoneyFormatter $money): View
    {
        abort_unless(app()->isLocal(), 404);

        $paginator = new LengthAwarePaginator([], 30, 10, 2, ['path' => '/_styleguide/']);
        $images = [['url' => '/favicon.ico', 'alt' => 'Product A'], ['url' => '/favicon.ico', 'alt' => 'Product A detail']];
        $tabs = [
            ['url' => '#main', 'icon' => 'home', 'label' => 'Home', 'active' => true],
            ['url' => '#main', 'icon' => 'squares-2x2', 'label' => 'Categories'],
            ['url' => '#main', 'icon' => 'magnifying-glass', 'label' => 'Search'],
            ['url' => '#main', 'icon' => 'shopping-bag', 'label' => 'Cart', 'badge' => 2],
            ['url' => '#main', 'icon' => 'user', 'label' => 'Account'],
        ];

        $sample = static fn (int $minor): Money => Money::ofMinor($minor, $currency->code(), $currency->exponent());

        return view('store.styleguide', [
            'pages' => $pages,
            'registry' => $registry,
            'components' => $components,
            'props' => $props,
            // The samples are written in English whatever language the shop runs in.
            'sampleLanguage' => 'en',
            // Seven digits before the decimals, for the long text specimens.
            'amount' => $money->format($sample(123456789), app()->getLocale()),
            'icons' => $inventory->names(),
            'livewireComponents' => $inventory->livewireComponents(),
            'tokenGroups' => $tokens->grouped(),
            'paginator' => $paginator,
            'images' => $images,
            'tabs' => $tabs,
            'price' => $sample(245000),
            'priceWithFraction' => $sample(245090),
            'compareAt' => $sample(289000),
            'swatchWhite' => 'white',
            'swatchGrey' => 'gray',
            'sampleImage' => new ResponsiveImage('/favicon.ico', '/favicon.ico', '/favicon.ico 160w', 96, 96),
        ]);
    }

    /** The design tokens as a W3C DTCG document, for design tools. */
    public function tokens(DtcgTokenExport $export): JsonResponse
    {
        abort_unless(app()->isLocal(), 404);

        return response()->json($export->document(), 200, ['Content-Disposition' => 'inline; filename="tokens.json"'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /** Draws the shop's own error page for one status code, so every code can be looked at without causing it. */
    public function error(int $code): never
    {
        abort_unless(app()->isLocal() && in_array($code, StyleguidePages::ERROR_CODES, true), 404);

        abort($code);
    }

    /** One mail of the shop as the HTML or the plain-text part, built from sample records that are rolled back afterwards. */
    public function mail(Request $request, PreviewRegistry $registry, SampleRecords $sample, string $key = ''): Response
    {
        abort_unless(app()->isLocal(), 404);

        $builder = $registry->mails()[$key] ?? null;
        abort_if($builder === null, 404);

        return $sample->within(function (SampleRecords $records) use ($builder, $request): Response {
            $mail = $builder($records);

            if ($request->string('format')->toString() === 'text') {
                $mail->render();
                $textView = $mail->textView;
                abort_if(! is_string($textView) || $textView === '', 404);

                return response(app(ViewFactory::class)->file(app('view.finder')->find($textView), $mail->buildViewData())->render(), 200, ['Content-Type' => 'text/plain; charset=utf-8']);
            }

            return response($mail->render());
        });
    }

    /** One document of the shop as the PDF or as the same template in the browser. */
    public function pdf(Request $request, PreviewRegistry $registry, SampleRecords $sample, string $key): Response
    {
        abort_unless(app()->isLocal(), 404);

        $builder = $registry->pdfs()[$key] ?? null;
        abort_if($builder === null, 404);

        return $sample->within(function (SampleRecords $records) use ($builder, $request): Response {
            $preview = $builder($records);

            if ($request->string('format')->toString() === 'html') {
                return response($preview->markup());
            }

            return response($preview->pdf(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline']);
        });
    }

    /** One Livewire component of the storefront on a page of its own, drawn from sample data that is rolled back afterwards. */
    public function livewire(LivewireSamples $samples, SampleRecords $sample, string $name): Response
    {
        abort_unless(app()->isLocal() && in_array($name, $samples->names(), true), 404);

        return $sample->within(fn (SampleRecords $records): Response => response(view('store.styleguide-livewire', [
            'name' => $name,
            'params' => $samples->params($name, $records),
        ])->render()));
    }
}
