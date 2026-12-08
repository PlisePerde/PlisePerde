@props(['type', 'title', 'description' => null, 'breadcrumbs' => [], 'meta' => null, 'chips' => [], 'step' => null, 'schema' => true, 'level' => 1, 'clamp' => null])

@php
    $headerType = $type instanceof \App\Enums\PageHeaderType ? $type : \App\Enums\PageHeaderType::from($type);
    // The order page keeps its payment instructions whole; elsewhere a long description folds (PH-06).
    $clamp ??= $headerType !== \App\Enums\PageHeaderType::Order;
    $descriptionId = 'page-description';
    $headingTag = 'h'.min(6, max(1, (int) $level));
    $crumbSchema = $schema && $breadcrumbs !== [];
    if ($breadcrumbs === [] && $headerType->showsBreadcrumbs()) {
        $breadcrumbs = [['label' => app(\App\Settings\GeneralSettings::class)->brand_name, 'url' => app(\App\Services\Routing\ContentUrl::class)->home()], ['label' => $title]];
    }
    $metaLines = array_values(array_filter((array) $meta, static fn (mixed $line): bool => is_string($line) && $line !== ''));
    $step ??= $headerType->defaultStep();
@endphp

<header data-page-header="{{ $headerType->value }}" data-page-title="{{ $title }}" {{ $attributes->class(['relative border-b border-border', 'blueprint overflow-x-clip' => $headerType->isMeasured()]) }}>
    @if ($headerType->isPleated())
        <svg aria-hidden="true" focusable="false" class="pointer-events-none absolute inset-y-0 inset-e-0 hidden h-full w-48 text-border md:block lg:w-72" viewBox="0 0 288 120" preserveAspectRatio="none" fill="none" stroke="currentColor" stroke-width="1"><path d="M0 120 L24 0 L48 120 L72 0 L96 120 L120 0 L144 120 L168 0 L192 120 L216 0 L240 120 L264 0 L288 120" vector-effect="non-scaling-stroke"/></svg>
    @endif
    @if ($headerType->isMeasured())
        <x-store.corner-marks />
    @endif
    <div class="container-page relative flex flex-col gap-title-desc py-page-header">
        <{{ $headingTag }} @class(['type-page-title', 'max-w-full break-words', 'max-lg:sr-only' => $headerType === \App\Enums\PageHeaderType::Checkout])>{{ $title }}</{{ $headingTag }}>
        @if ($description !== null && ! $clamp)
            <p id="{{ $descriptionId }}" class="type-description max-w-prose">{{ $description }}</p>
        @elseif ($description !== null)
            {{-- The clamp is applied by Alpine only, when at least two lines would be hidden, so the whole text stays readable without JavaScript (PH-06). --}}
            <div x-data="clampText" x-on:resize.window.debounce.150ms="measure()" class="max-w-prose min-w-0">
                <p id="{{ $descriptionId }}" x-ref="text" x-bind:class="{ 'line-clamp-2': overflowing && ! expanded }" class="type-description">{{ $description }}</p>
                <x-store.button variant="link" x-cloak x-show="overflowing" aria-controls="{{ $descriptionId }}" x-bind:aria-expanded="expanded" x-on:click="toggle()" x-text="expanded ? {{ \Illuminate\Support\Js::from(__('store.read_less')) }} : {{ \Illuminate\Support\Js::from(__('store.read_more')) }}">{{ __('store.read_more') }}</x-store.button>
            </div>
        @endif
        @if ($breadcrumbs !== [] && $headerType->showsBreadcrumbs())
            <x-store.breadcrumb :items="$breadcrumbs" :schema="$crumbSchema" />
        @endif
        @foreach ($metaLines as $line)
            <p class="type-data">{{ $line }}</p>
        @endforeach
        @if ($chips !== [])
            <ul role="list" class="flex flex-wrap gap-2" data-header-chips>
                @foreach ($chips as $chip)
                    <li class="flex max-w-full min-w-0"><x-store.tag :label="$chip" /></li>
                @endforeach
            </ul>
        @endif
        @if ($step !== null)
            @php
                $checkoutSteps = [];

                foreach (['cart', 'checkout', 'confirmation'] as $number => $name) {
                    $checkoutSteps[] = ['label' => __('page_header.steps.'.$name), 'state' => match (true) {
                        $number + 1 < $step => 'complete',
                        $number + 1 === $step => 'current',
                        default => 'incomplete',
                    }];
                }
            @endphp
            <x-store.progress-indicator :steps="$checkoutSteps" :label="__('page_header.steps_label')" :compact="true" data-checkout-steps />
        @endif
        @if (! $slot->isEmpty())
            <div class="flex min-w-0 flex-wrap gap-action">{{ $slot }}</div>
        @endif
    </div>
</header>
