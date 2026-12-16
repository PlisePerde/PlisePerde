<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Evidence of the stable registry entries (spec 064, gates G3, G6, G9, G10)
|--------------------------------------------------------------------------
|
| ComponentRegistryTest checks every line against the files it names. An interaction test must name its component; where it
| drives it through other words (an id prefix, a data attribute), interaction_marker names those words.
| Gates G5 (axe on every style guide tab, DesignSystemV2StyleguideBrowserTest) and G8 (visual run of every tab, VisualRegressionBrowserTest)
| hold for the style guide as a whole, not entry by entry.
|
*/

return [
    'accordion' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/LayoutComponentsTest.php',
            'interaction' => 'tests/Browser/DesignSystemV2InteractionBrowserTest.php',
            'specimen' => 'sg-l-accordion',
            'no_consumer' => 'Generic layout piece: the current pages are served by their own named components.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'added-to-cart-confirmation' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ShoppingComponentsTest.php',
            'specimen' => 'sg-l-added-to-cart-confirmation',
            'consumer' => 'resources/views/livewire/store/mini-cart.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'address-autocomplete' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ControlsComponentsTest.php',
            'interaction' => 'tests/Browser/StyleguideControlsBrowserTest.php',
            'interaction_marker' => 'address',
            'specimen' => 'sg-l-address-autocomplete',
            'consumer' => 'resources/views/store/checkout/place-search.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'alert' => [
        'stable_since' => '1.1.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-alert',
            'consumer' => 'resources/views/livewire/store/appointment-form.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'analytics-event' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'consumer' => 'resources/views/livewire/store/category-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'announcement-bar' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Pages/PageComponentsDesignTest.php',
            'specimen' => 'sg-l-announcement-bar',
            'consumer' => 'resources/views/components/store/layout.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'app-bar' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/AppShellTest.php',
            'specimen' => 'sg-l-app-bar',
            'consumer' => 'resources/views/filament/customer/hooks/store-header.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'apple-meta' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'consumer' => 'resources/views/errors/maintenance.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'applied-filters' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-applied-filters',
            'consumer' => 'resources/views/livewire/store/category-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'article-card' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-article-card',
            'consumer' => 'resources/views/store/home-blocks/blog.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'async-region' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/StatesComponentsTest.php',
            'specimen' => 'sg-l-async-region',
            'consumer' => 'resources/views/livewire/store/quick-view-panel.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'audio-player' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/MediaComponentsTest.php',
            'specimen' => 'sg-l-audio-player',
            'no_consumer' => 'Editorial piece with no content type that carries it yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'author-box' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-author-box',
            'consumer' => 'resources/views/store/post.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'avatar' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/OverlayComponentsTest.php',
            'interaction' => 'tests/Browser/DesignSystemV2InteractionBrowserTest.php',
            'specimen' => 'sg-l-avatar',
            'consumer' => 'resources/views/components/store/author-box.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'avatar-group' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/OverlayComponentsTest.php',
            'specimen' => 'sg-l-avatar-group',
            'no_consumer' => 'Data display no current page has the data for.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'back-to-top' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/LayoutComponentsTest.php',
            'interaction' => 'tests/Browser/CatalogContentBrowserTest.php',
            'specimen' => 'sg-l-back-to-top',
            'consumer' => 'resources/views/components/store/layout.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'badge' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-badge',
            'consumer' => 'resources/views/store/order-thanks.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'blind-preview' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-blind-preview',
            'consumer' => 'resources/views/livewire/store/product-wizard.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'blockquote' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/MediaComponentsTest.php',
            'specimen' => 'sg-l-blockquote',
            'no_consumer' => 'Editorial piece with no content type that carries it yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'blog-tools' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-blog-tools',
            'consumer' => 'resources/views/store/blog.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'bottom-bar' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Foundation/FoundationComponentsTest.php',
            'specimen' => 'sg-l-bottom-bar',
            'consumer' => 'resources/views/livewire/store/cart-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'bottom-sheet' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-bottom-sheet',
            'consumer' => 'resources/views/livewire/store/category-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'brand-mark' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-brand-mark',
            'consumer' => 'resources/views/components/store/footer.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'breadcrumb' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-breadcrumb',
            'consumer' => 'resources/views/components/store/page-header.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'button' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Foundation/FoundationComponentsTest.php',
            'specimen' => 'sg-l-button',
            'consumer' => 'resources/views/errors/maintenance.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'button-group' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/FieldsComponentsTest.php',
            'specimen' => 'sg-l-button-group',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'campaign-area' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignBriefParityTest.php',
            'specimen' => 'sg-l-campaign-area',
            'consumer' => 'resources/views/admin/banner-preview.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'card' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/LayoutComponentsTest.php',
            'specimen' => 'sg-l-card',
            'no_consumer' => 'Generic layout piece: the current pages are served by their own named components.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'card-group' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/LayoutComponentsTest.php',
            'specimen' => 'sg-l-card-group',
            'no_consumer' => 'Generic layout piece: the current pages are served by their own named components.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'career-card' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-career-card',
            'consumer' => 'resources/views/components/store/career-list.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'career-list' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-career-list',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'carousel' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/MediaComponentsTest.php',
            'specimen' => 'sg-l-carousel',
            'consumer' => 'resources/views/components/store/testimonial-group.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'cart-line' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Checkout/CheckoutComponentsTest.php',
            'specimen' => 'sg-l-cart-line',
            'consumer' => 'resources/views/livewire/store/cart-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'cart-removed' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-cart-removed',
            'consumer' => 'resources/views/livewire/store/cart-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'case-study-card' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-case-study-card',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'category-card' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CardImageAttributesTest.php',
            'specimen' => 'sg-l-category-card',
            'consumer' => 'resources/views/errors/storefront.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'category-sheet' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-category-sheet',
            'consumer' => 'resources/views/components/store/layout.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'certificates' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-certificates',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'checkbox' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/StatesComponentsTest.php',
            'specimen' => 'sg-l-checkbox',
            'consumer' => 'resources/views/livewire/store/appointment-form.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'checkout-stage' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Checkout/CheckoutComponentsTest.php',
            'specimen' => 'sg-l-checkout-stage',
            'consumer' => 'resources/views/livewire/store/checkout-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'chip' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Foundation/FoundationComponentsTest.php',
            'specimen' => 'sg-l-chip',
            'consumer' => 'resources/views/errors/storefront.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'columns' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/LayoutComponentsTest.php',
            'specimen' => 'sg-l-columns',
            'no_consumer' => 'Generic layout piece: the current pages are served by their own named components.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'combobox' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ControlsComponentsTest.php',
            'interaction' => 'tests/Browser/StyleguideControlsBrowserTest.php',
            'specimen' => 'sg-l-combobox',
            'consumer' => 'resources/views/components/store/address-autocomplete.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'compare-bar' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CommerceComponentsTest.php',
            'interaction' => 'tests/Browser/ProductComparisonBrowserTest.php',
            'specimen' => 'sg-l-compare-bar',
            'consumer' => 'resources/views/components/store/layout.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'compare-table' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CommerceComponentsTest.php',
            'interaction' => 'tests/Browser/ProductComparisonBrowserTest.php',
            'specimen' => 'sg-l-compare-table',
            'consumer' => 'resources/views/livewire/store/comparison-table.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'compare-toggle' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CommerceComponentsTest.php',
            'interaction' => 'tests/Browser/ProductComparisonBrowserTest.php',
            'specimen' => 'sg-l-compare-toggle',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'contact-actions' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-contact-actions',
            'consumer' => 'resources/views/store/page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'contact-card' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-contact-card',
            'consumer' => 'resources/views/store/home-blocks/contact.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'content-blocks' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Pages/PageComponentsDesignTest.php',
            'specimen' => 'sg-l-content-blocks',
            'consumer' => 'resources/views/livewire/store/product-wizard.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'content-switcher' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ControlsComponentsTest.php',
            'interaction' => 'tests/Browser/StyleguideControlsBrowserTest.php',
            'specimen' => 'sg-l-content-switcher',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'cookie-actions' => [
        'stable_since' => '2.1.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/TopBarTest.php',
            'consumer' => 'resources/views/livewire/store/cookie-consent.blade.php',
            'reviewed' => '2026-12-05',
        ],
        'no_specimen' => 'Its words come from the language files and the network names; the render test covers it.',
    ],
    'cookie-register' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Consent/ConsentLifetimeTest.php',
            'specimen' => 'sg-l-cookie-register',
            'consumer' => 'resources/views/livewire/store/cookie-consent.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'cookie-table' => [
        'stable_since' => '2.1.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/TopBarTest.php',
            'consumer' => 'resources/views/components/store/cookie-register.blade.php',
            'reviewed' => '2026-12-05',
        ],
        'no_specimen' => 'Its words come from the language files and the network names; the render test covers it.',
    ],
    'measure-drawing' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/MeasureDrawingTest.php',
            'consumer' => 'resources/views/errors/storefront.blade.php',
            'reviewed' => '2026-12-13',
        ],
    ],
    'corner-marks' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Architecture/CornerMarksUsageTest.php',
            'consumer' => 'resources/views/errors/maintenance.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'counter-badge' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/MediaComponentsTest.php',
            'specimen' => 'sg-l-counter-badge',
            'no_consumer' => 'Editorial piece with no content type that carries it yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'country-select' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/FieldsComponentsTest.php',
            'specimen' => 'sg-l-country-select',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'coupon-field' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CommerceComponentsTest.php',
            'interaction' => 'tests/Browser/CartCheckoutComponentsBrowserTest.php',
            'specimen' => 'sg-l-coupon-field',
            'consumer' => 'resources/views/livewire/store/cart-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'cta-band' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-cta-band',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'currency-input' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/FieldsComponentsTest.php',
            'specimen' => 'sg-l-currency-input',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'data-table' => [
        'stable_since' => '1.1.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Forms/FormsAndOverlaysDesignTest.php',
            'specimen' => 'sg-l-data-table',
            'consumer' => 'resources/views/components/store/content-blocks.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'date-picker' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ControlsComponentsTest.php',
            'interaction' => 'tests/Browser/StyleguideControlsBrowserTest.php',
            'interaction_marker' => '#dp-',
            'specimen' => 'sg-l-date-picker',
            'consumer' => 'resources/views/components/store/date-range-picker.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'date-range-picker' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/FieldsComponentsTest.php',
            'specimen' => 'sg-l-date-range-picker',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'delivery-estimate' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CommerceComponentsTest.php',
            'specimen' => 'sg-l-delivery-estimate',
            'consumer' => 'resources/views/livewire/store/cart-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'dialog' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Foundation/FoundationComponentsTest.php',
            'specimen' => 'sg-l-dialog',
            'consumer' => 'resources/views/components/store/bottom-sheet.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'dimension-input' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-dimension-input',
            'consumer' => 'resources/views/livewire/store/product-wizard.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'discount-rows' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-discount-rows',
            'consumer' => 'resources/views/livewire/store/cart-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'divider' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/MediaComponentsTest.php',
            'specimen' => 'sg-l-divider',
            'no_consumer' => 'Editorial piece with no content type that carries it yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'document-preview' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/MediaComponentsTest.php',
            'specimen' => 'sg-l-document-preview',
            'no_consumer' => 'Editorial piece with no content type that carries it yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'download-block' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-download-block',
            'consumer' => 'resources/views/components/store/content-blocks.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'drawer' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-drawer',
            'consumer' => 'resources/views/livewire/store/product-wizard.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'edited-notice' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-edited-notice',
            'consumer' => 'resources/views/livewire/store/product-questions.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'empty-cart-actions' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-empty-cart-actions',
            'consumer' => 'resources/views/livewire/store/cart-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'empty-results' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CommerceComponentsTest.php',
            'specimen' => 'sg-l-empty-results',
            'consumer' => 'resources/views/store/search.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'empty-state' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Foundation/FoundationComponentsTest.php',
            'specimen' => 'sg-l-empty-state',
            'consumer' => 'resources/views/livewire/store/cart-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'error-summary' => [
        'stable_since' => '1.1.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Foundation/FoundationComponentsTest.php',
            'specimen' => 'sg-l-error-summary',
            'consumer' => 'resources/views/livewire/store/appointment-form.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'event-card' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-event-card',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'fabric-facts' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-fabric-facts',
            'consumer' => 'resources/views/livewire/store/wizard-groups.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'fabric-table' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-fabric-table',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'facet-values' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-facet-values',
            'consumer' => 'resources/views/livewire/store/category-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'faq' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Pages/PageComponentsDesignTest.php',
            'specimen' => 'sg-l-faq',
            'consumer' => 'resources/views/store/category.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'feature-grid' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-feature-grid',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'feature-item' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-feature-item',
            'consumer' => 'resources/views/store/home-blocks/features.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'field' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-field',
            'consumer' => 'resources/views/livewire/store/appointment-form.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'fieldset' => [
        'stable_since' => '1.1.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Foundation/FoundationComponentsTest.php',
            'specimen' => 'sg-l-fieldset',
            'consumer' => 'resources/views/livewire/store/appointment-form.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'file-uploader' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ControlsComponentsTest.php',
            'interaction' => 'tests/Browser/StyleguideControlsBrowserTest.php',
            'specimen' => 'sg-l-file-uploader',
            'consumer' => 'resources/views/components/store/job-application-form.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'filter-chip' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-filter-chip',
            'consumer' => 'resources/views/components/store/applied-filters.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'filter-group' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-filter-group',
            'consumer' => 'resources/views/livewire/store/category-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'footer' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Legal/EuObligationsTest.php',
            'specimen' => 'sg-l-footer',
            'consumer' => 'resources/views/errors/storefront.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'footnote' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/MediaComponentsTest.php',
            'specimen' => 'sg-l-footnote',
            'no_consumer' => 'Editorial piece with no content type that carries it yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'footnote-list' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/MediaComponentsTest.php',
            'specimen' => 'sg-l-footnote-list',
            'no_consumer' => 'Editorial piece with no content type that carries it yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'form-stepper' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/FieldsComponentsTest.php',
            'specimen' => 'sg-l-form-stepper',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'free-shipping-progress' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CommerceComponentsTest.php',
            'specimen' => 'sg-l-free-shipping-progress',
            'consumer' => 'resources/views/livewire/store/cart-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'gallery' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-gallery',
            'consumer' => 'resources/views/components/store/product-media.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'gift-note' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CommerceComponentsTest.php',
            'interaction' => 'tests/Browser/StyleguideCommerceBrowserTest.php',
            'specimen' => 'sg-l-gift-note',
            'no_consumer' => 'No server field stores a gift note; wiring it is a product decision (DSV2-137).',
            'reviewed' => '2026-12-05',
        ],
    ],
    'grid' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-grid',
            'consumer' => 'resources/views/errors/storefront.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'guarantee-notice' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-guarantee-notice',
            'consumer' => 'resources/views/livewire/store/checkout-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'header' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Search/SearchSuggestionsTest.php',
            'specimen' => 'sg-l-header',
            'consumer' => 'resources/views/errors/storefront.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'helper-text' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/MediaComponentsTest.php',
            'specimen' => 'sg-l-helper-text',
            'consumer' => 'resources/views/components/store/audio-player.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'hero' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-hero',
            'consumer' => 'resources/views/components/store/campaign-area.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'honeypot' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/HoneypotFieldSizeTest.php',
            'consumer' => 'resources/views/livewire/store/appointment-form.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'icon' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Foundation/FoundationComponentsTest.php',
            'consumer' => 'resources/views/errors/storefront.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'icon-button' => [
        'stable_since' => '1.1.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-icon-button',
            'consumer' => 'resources/views/livewire/store/category-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'image-fallback' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/StatesComponentsTest.php',
            'interaction' => 'tests/Browser/DesignSystemV2InteractionBrowserTest.php',
            'specimen' => 'sg-l-image-fallback',
            'consumer' => 'resources/views/components/store/responsive-image.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'image-text' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Security/ContentBlockXssTest.php',
            'specimen' => 'sg-l-image-text',
            'consumer' => 'resources/views/store/home-blocks/image_text.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'info-panel' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/LayoutComponentsTest.php',
            'specimen' => 'sg-l-info-panel',
            'no_consumer' => 'Generic layout piece: the current pages are served by their own named components.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'inline-loading' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/OverlayComponentsTest.php',
            'specimen' => 'sg-l-inline-loading',
            'consumer' => 'resources/views/components/store/search-suggestions.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'input' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Architecture/StorefrontRawFormControlsTest.php',
            'specimen' => 'sg-l-input',
            'consumer' => 'resources/views/livewire/store/appointment-form.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'input-group' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/FieldsComponentsTest.php',
            'specimen' => 'sg-l-input-group',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'instagram-grid' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-instagram-grid',
            'consumer' => 'resources/views/store/home-blocks/instagram.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'install-prompt' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-install-prompt',
            'consumer' => 'resources/views/components/store/layout.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'job-application-form' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-job-application-form',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'keep-configuration' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-keep-configuration',
            'consumer' => 'resources/views/livewire/store/product-wizard.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'currency-choices' => [
        'stable_since' => '2.2.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/LanguageControlsTest.php',
            'specimen' => 'sg-l-currency-choices',
            'consumer' => 'resources/views/components/store/locale-menu.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'flag' => [
        'stable_since' => '2.2.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/LanguageControlsTest.php',
            'specimen' => 'sg-l-flag',
            'consumer' => 'resources/views/components/store/language-links.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'language-layer' => [
        'stable_since' => '2.2.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/LanguageControlsTest.php',
            'specimen' => 'sg-l-language-layer',
            'consumer' => 'resources/views/components/store/layout.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'language-links' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-language-links',
            'consumer' => 'resources/views/components/store/language-layer.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'language-switcher' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-language-switcher',
            'consumer' => 'resources/views/components/store/layout.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'layout' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Localization/JsTranslationsTest.php',
            'consumer' => 'resources/views/admin/banner-preview.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'lightbox' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/MediaComponentsTest.php',
            'specimen' => 'sg-l-lightbox',
            'consumer' => 'resources/views/livewire/store/product-reviews.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'line-choices' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-line-choices',
            'consumer' => 'resources/views/components/store/cart-line.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'line-picture' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-line-picture',
            'consumer' => 'resources/views/components/store/cart-line.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'link' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/MediaComponentsTest.php',
            'specimen' => 'sg-l-link',
            'consumer' => 'resources/views/errors/storefront.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'list-row' => [
        'stable_since' => '1.1.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Forms/FormsAndOverlaysDesignTest.php',
            'specimen' => 'sg-l-list-row',
            'no_consumer' => 'Editorial piece with no content type that carries it yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'load-more' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-load-more',
            'consumer' => 'resources/views/livewire/store/category-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'locale-menu' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Pages/PageComponentsDesignTest.php',
            'specimen' => 'sg-l-locale-menu',
            'consumer' => 'resources/views/components/store/topbar.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'locale-suggestion' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-locale-suggestion',
            'consumer' => 'resources/views/components/store/layout.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'map-card' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-map-card',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'measure-guarantee' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-measure-guarantee',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'measure-help' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-measure-help',
            'consumer' => 'resources/views/livewire/store/product-wizard.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'measure-responsibility' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-measure-responsibility',
            'consumer' => 'resources/views/livewire/store/cart-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'mega-panel' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-mega-panel',
            'consumer' => 'resources/views/components/store/header.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'modal' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Forms/FormsAndOverlaysDesignTest.php',
            'specimen' => 'sg-l-modal',
            'consumer' => 'resources/views/livewire/store/quick-view-panel.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'multi-select' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/FieldsComponentsTest.php',
            'specimen' => 'sg-l-multi-select',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'news-card' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-news-card',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'google-rating' => [
        'stable_since' => '2.2.0',
        'evidence' => [
            'test' => 'tests/Feature/Settings/GoogleRatingBadgeTest.php',
            'specimen' => 'sg-l-google-rating',
            'consumer' => 'resources/views/components/store/footer.blade.php',
            'reviewed' => '2026-12-14',
        ],
    ],
    'newsletter-band' => [
        'stable_since' => '2.2.0',
        'evidence' => [
            'test' => 'tests/Feature/Messaging/NewsletterWithoutScriptTest.php',
            'specimen' => 'sg-l-newsletter-band',
            'consumer' => 'resources/views/components/store/footer.blade.php',
            'reviewed' => '2026-12-14',
        ],
    ],
    'newsletter-signup' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-newsletter-signup',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'number-stepper' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ControlsComponentsTest.php',
            'interaction' => 'tests/Browser/StyleguideControlsBrowserTest.php',
            'interaction_marker' => '#ns-',
            'specimen' => 'sg-l-number-stepper',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'offer-card' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-offer-card',
            'consumer' => 'resources/views/components/store/sector-card.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'offer-list' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-offer-list',
            'consumer' => 'resources/views/livewire/store/cart-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'option-card' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-option-card',
            'consumer' => 'resources/views/livewire/store/wizard-groups.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'option-pill' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-option-pill',
            'consumer' => 'resources/views/livewire/store/contact-form.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'order-confirmation-summary' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ShoppingComponentsTest.php',
            'specimen' => 'sg-l-order-confirmation-summary',
            'consumer' => 'resources/views/store/order-thanks.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'order-summary' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Foundation/FoundationComponentsTest.php',
            'interaction' => 'tests/Browser/DesignSystemV2InteractionBrowserTest.php',
            'specimen' => 'sg-l-order-summary',
            'consumer' => 'resources/views/livewire/store/cart-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'order-timeline' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CommerceComponentsTest.php',
            'specimen' => 'sg-l-order-timeline',
            'consumer' => 'resources/views/store/order-thanks.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'otp-field' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/FieldsComponentsTest.php',
            'specimen' => 'sg-l-otp-field',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'page-header' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Pages/PageComponentsDesignTest.php',
            'specimen' => 'sg-l-page-header',
            'consumer' => 'resources/views/store/appointment.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'pagination' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-pagination',
            'consumer' => 'resources/views/store/blog.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'partner-logos' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-partner-logos',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'password-field' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/FieldsComponentsTest.php',
            'specimen' => 'sg-l-password-field',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'payment-marks' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-payment-marks',
            'consumer' => 'resources/views/livewire/store/checkout-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'payment-state-panel' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Checkout/CheckoutComponentsTest.php',
            'specimen' => 'sg-l-payment-state-panel',
            'consumer' => 'resources/views/store/card-payment.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'phone-input' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Forms/FormsAndOverlaysDesignTest.php',
            'specimen' => 'sg-l-phone-input',
            'consumer' => 'resources/views/livewire/store/appointment-form.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'popover' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/OverlayComponentsTest.php',
            'interaction' => 'tests/Browser/DesignSystemV2InteractionBrowserTest.php',
            'specimen' => 'sg-l-popover',
            'no_consumer' => 'Hint or disclosure layer no current page needs: the pages write their help as visible text.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'post-list' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CatalogContentAdoptionTest.php',
            'specimen' => 'sg-l-post-list',
            'consumer' => 'resources/views/store/blog-author.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'postal-code-field' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/FieldsComponentsTest.php',
            'specimen' => 'sg-l-postal-code-field',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'press-kit' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-press-kit',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'price' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-price',
            'consumer' => 'resources/views/livewire/store/product-wizard.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'price-range' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ControlsComponentsTest.php',
            'interaction' => 'tests/Browser/StyleguideControlsBrowserTest.php',
            'specimen' => 'sg-l-price-range',
            'consumer' => 'resources/views/livewire/store/category-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'privacy-notice' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-privacy-notice',
            'consumer' => 'resources/views/livewire/store/appointment-form.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'product-card' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-product-card',
            'consumer' => 'resources/views/errors/storefront.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'product-limits' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Catalog/RichCatalogTextTest.php',
            'specimen' => 'sg-l-product-limits',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'product-media' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-product-media',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'product-safety' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Catalog/RichCatalogTextTest.php',
            'specimen' => 'sg-l-product-safety',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'product-section' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-product-section',
            'no_consumer' => 'Editorial piece with no content type that carries it yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'product-warranty' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-product-warranty',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'production-line' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/TabularMeasuresTest.php',
            'specimen' => 'sg-l-production-line',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'progress-bar' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/OverlayComponentsTest.php',
            'specimen' => 'sg-l-progress-bar',
            'no_consumer' => 'Data display no current page has the data for.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'progress-indicator' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/OverlayComponentsTest.php',
            'specimen' => 'sg-l-progress-indicator',
            'consumer' => 'resources/views/components/store/form-stepper.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'project-card' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-project-card',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'promo-terms' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ShoppingComponentsTest.php',
            'specimen' => 'sg-l-promo-terms',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'prose' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Foundation/FoundationComponentsTest.php',
            'specimen' => 'sg-l-prose',
            'consumer' => 'resources/views/store/blog-author.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'quantity' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-quantity',
            'consumer' => 'resources/views/livewire/store/cart-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'quick-view' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CommerceComponentsTest.php',
            'interaction' => 'tests/Browser/StyleguideCommerceBrowserTest.php',
            'specimen' => 'sg-l-quick-view',
            'no_consumer' => 'The shop quick view is the Livewire panel (x-store.modal with x-store.quick-view-body), which loads on demand; this wrapper serves a page that has the data when it renders.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'quick-view-body' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-quick-view-body',
            'consumer' => 'resources/views/livewire/store/quick-view-panel.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'quick-view-button' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'interaction' => 'tests/Browser/ProductComparisonBrowserTest.php',
            'interaction_marker' => 'data-quick-view-open',
            'specimen' => 'sg-l-quick-view-button',
            'no_consumer' => 'The product card draws the same action itself inside its sliding action bar (spec 087) and fires the same quick-view event; the component serves lists that do not use that bar.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'quote-request-form' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-quote-request-form',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'radio' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Forms/FormsAndOverlaysDesignTest.php',
            'specimen' => 'sg-l-radio',
            'consumer' => 'resources/views/livewire/store/category-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'rating-distribution' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'interaction' => 'tests/Feature/Reviews/ReviewFiltersTest.php',
            'specimen' => 'sg-l-rating-distribution',
            'consumer' => 'resources/views/livewire/store/product-reviews.blade.php',
            'reviewed' => '2026-12-16',
        ],
    ],
    'verified-mark' => [
        'stable_since' => '2.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ProductReviewComponentsTest.php',
            'specimen' => 'sg-l-verified-mark',
            'consumer' => 'resources/views/components/store/product-review.blade.php',
            'reviewed' => '2026-12-16',
        ],
    ],
    'product-review' => [
        'stable_since' => '2.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ProductReviewComponentsTest.php',
            'interaction' => 'tests/Feature/Reviews/ReviewFiltersTest.php',
            'specimen' => 'sg-l-product-review',
            'consumer' => 'resources/views/livewire/store/product-reviews.blade.php',
            'reviewed' => '2026-12-16',
        ],
    ],
    'recently-viewed' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-recently-viewed',
            'consumer' => 'resources/views/store/cart.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'region-selector' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-region-selector',
            'consumer' => 'resources/views/components/store/footer.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'related-content' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-related-content',
            'consumer' => 'resources/views/store/post.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'resource-list' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-resource-list',
            'consumer' => 'resources/views/components/store/press-kit.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'responsive-image' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/StatesComponentsTest.php',
            'specimen' => 'sg-l-responsive-image',
            'consumer' => 'resources/views/components/store/added-to-cart-confirmation.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'result-count' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ShoppingComponentsTest.php',
            'specimen' => 'sg-l-result-count',
            'consumer' => 'resources/views/livewire/store/category-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'retry-block' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/StatesComponentsTest.php',
            'specimen' => 'sg-l-retry-block',
            'consumer' => 'resources/views/components/store/async-region.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'return-guard-notice' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ShoppingComponentsTest.php',
            'specimen' => 'sg-l-return-guard-notice',
            'consumer' => 'resources/views/store/card-payment.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'sample-dispatch' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-sample-dispatch',
            'consumer' => 'resources/views/livewire/store/fabric-sample-catalog.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'saved-configurations' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-saved-configurations',
            'consumer' => 'resources/views/store/cart.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'search-filters' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-search-filters',
            'consumer' => 'resources/views/store/search.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'search-help' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-search-help',
            'consumer' => 'resources/views/store/search.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'search-suggestions' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/LayoutComponentsTest.php',
            'interaction' => 'tests/Browser/DesignSystemV2InteractionBrowserTest.php',
            'specimen' => 'sg-l-search-suggestions',
            'no_consumer' => 'The live search box draws its own list; this drawing-only list serves a page without a Livewire island.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'section' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/LayoutComponentsTest.php',
            'specimen' => 'sg-l-section',
            'no_consumer' => 'Generic layout piece: the current pages are served by their own named components.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'section-heading' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Foundation/FoundationComponentsTest.php',
            'specimen' => 'sg-l-section-heading',
            'consumer' => 'resources/views/store/home-blocks/blog.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'sector-card' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-sector-card',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'select' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/StatesComponentsTest.php',
            'specimen' => 'sg-l-select',
            'consumer' => 'resources/views/livewire/store/appointment-form.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'service-card' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-service-card',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'session-expired-panel' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ShoppingComponentsTest.php',
            'specimen' => 'sg-l-session-expired-panel',
            'consumer' => 'resources/views/livewire/store/checkout-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'share-links' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-share-links',
            'consumer' => 'resources/views/store/post.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'shell-menu' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-shell-menu',
            'consumer' => 'resources/views/filament/customer/hooks/store-header.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'shop-location' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-shop-location',
            'consumer' => 'resources/views/store/contact.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'sitemap-list' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-sitemap-list',
            'consumer' => 'resources/views/store/sitemap.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'size-guide' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CommerceComponentsTest.php',
            'interaction' => 'tests/Browser/StyleguideCommerceBrowserTest.php',
            'specimen' => 'sg-l-size-guide',
            'no_consumer' => 'The wizard shows its measure help and product limits beside the fields; this dialog serves a page that has a size table.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'skeleton' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/NavigationTest.php',
            'consumer' => 'resources/views/livewire/store/offer-strip-placeholder.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'skip-links' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/LayoutComponentsTest.php',
            'specimen' => 'sg-l-skip-links',
            'consumer' => 'resources/views/components/store/layout.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'slider' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ControlsComponentsTest.php',
            'interaction' => 'tests/Browser/StyleguideControlsBrowserTest.php',
            'specimen' => 'sg-l-slider',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'social-links' => [
        'stable_since' => '2.1.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/TopBarTest.php',
            'consumer' => 'resources/views/components/store/topbar.blade.php',
            'reviewed' => '2026-12-05',
        ],
        'no_specimen' => 'Its words come from the language files and the network names; the render test covers it.',
    ],
    'social-icon' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'consumer' => 'resources/views/components/store/author-box.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'solution-card' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-solution-card',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'sort-select' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ShoppingComponentsTest.php',
            'specimen' => 'sg-l-sort-select',
            'consumer' => 'resources/views/livewire/store/category-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'spec-table' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-spec-table',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'spinner' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'consumer' => 'resources/views/components/store/button.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'split-button' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/FieldsComponentsTest.php',
            'specimen' => 'sg-l-split-button',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'standalone-shell' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'consumer' => 'resources/views/errors/partials/full.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'state-panel' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/StatesComponentsTest.php',
            'specimen' => 'sg-l-state-panel',
            'consumer' => 'resources/views/errors/partials/panel.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'stats' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-stats',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'sticky-cta' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-sticky-cta',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'stock-alert-form' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Foundation/FoundationComponentsTest.php',
            'specimen' => 'sg-l-stock-alert-form',
            'consumer' => 'resources/views/livewire/store/product-wizard.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'stock-line' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-stock-line',
            'consumer' => 'resources/views/livewire/store/product-wizard.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'store-rating' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-store-rating',
            'consumer' => 'resources/views/store/cart.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'store-review-card' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-store-review-card',
            'consumer' => 'resources/views/livewire/store/store-review-list.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'structured-list' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/OverlayComponentsTest.php',
            'specimen' => 'sg-l-structured-list',
            'no_consumer' => 'Data display no current page has the data for.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'subcategory-tiles' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-subcategory-tiles',
            'consumer' => 'resources/views/store/category.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'submit-button' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ShoppingComponentsTest.php',
            'specimen' => 'sg-l-submit-button',
            'consumer' => 'resources/views/livewire/store/bank-transfer-receipt-form.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'summary-list' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Checkout/CheckoutComponentsTest.php',
            'specimen' => 'sg-l-summary-list',
            'consumer' => 'resources/views/livewire/store/cart-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'support-links' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-support-links',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'swatch' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Commerce/CommerceComponentsDesignTest.php',
            'specimen' => 'sg-l-swatch',
            'consumer' => 'resources/views/livewire/store/wizard-groups.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'switch' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ControlsComponentsTest.php',
            'interaction' => 'tests/Browser/StyleguideControlsBrowserTest.php',
            'specimen' => 'sg-l-switch',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'tab-bar' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/NavigationTest.php',
            'specimen' => 'sg-l-tab-bar',
            'consumer' => 'resources/views/components/store/layout.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'tab-panel' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-tab-panel',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'tabs' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-tabs',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'tag' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/OverlayComponentsTest.php',
            'interaction' => 'tests/Browser/DesignSystemV2InteractionBrowserTest.php',
            'specimen' => 'sg-l-tag',
            'consumer' => 'resources/views/components/store/quick-view-body.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'tag-group' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/OverlayComponentsTest.php',
            'specimen' => 'sg-l-tag-group',
            'no_consumer' => 'Data display no current page has the data for.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'team-grid' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-team-grid',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'team-member' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-team-member',
            'consumer' => 'resources/views/components/store/team-grid.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'testimonial' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-testimonial',
            'consumer' => 'resources/views/components/store/testimonial-group.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'testimonial-group' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-testimonial-group',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'textarea' => [
        'stable_since' => '1.6.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-textarea',
            'consumer' => 'resources/views/livewire/store/appointment-form.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'time-picker' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/FieldsComponentsTest.php',
            'specimen' => 'sg-l-time-picker',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'timeline' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CorporateComponentsTest.php',
            'specimen' => 'sg-l-timeline',
            'no_consumer' => 'Corporate page block: the shop has no content type that carries it yet; ready for the corporate pages of the content module.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'title-block' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Foundation/FoundationComponentsTest.php',
            'specimen' => 'sg-l-title-block',
            'consumer' => 'resources/views/store/home-blocks/cta.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'toast' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-toast',
            'consumer' => 'resources/views/components/store/layout.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'toc' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Pages/PageComponentsDesignTest.php',
            'interaction' => 'tests/Browser/CatalogContentBrowserTest.php',
            'specimen' => 'sg-l-toc',
            'consumer' => 'resources/views/store/post.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'toggle-button' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/FieldsComponentsTest.php',
            'specimen' => 'sg-l-toggle-button',
            'no_consumer' => 'Form control for a kind of value no storefront form asks for yet.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'toggletip' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/OverlayComponentsTest.php',
            'interaction' => 'tests/Browser/DesignSystemV2InteractionBrowserTest.php',
            'specimen' => 'sg-l-toggletip',
            'no_consumer' => 'Hint or disclosure layer no current page needs: the pages write their help as visible text.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'tooltip' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/OverlayComponentsTest.php',
            'interaction' => 'tests/Browser/DesignSystemV2InteractionBrowserTest.php',
            'specimen' => 'sg-l-tooltip',
            'no_consumer' => 'Hint or disclosure layer no current page needs: the pages write their help as visible text.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'topbar' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-topbar',
            'consumer' => 'resources/views/components/store/header.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'tree-view' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/OverlayComponentsTest.php',
            'interaction' => 'tests/Browser/DesignSystemV2InteractionBrowserTest.php',
            'interaction_marker' => 'role=treeitem',
            'specimen' => 'sg-l-tree-view',
            'no_consumer' => 'Data display no current page has the data for.',
            'reviewed' => '2026-12-05',
        ],
    ],
    'trust-badges' => [
        'stable_since' => '2.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/CommerceComponentsTest.php',
            'specimen' => 'sg-l-trust-badges',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'turnstile' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-turnstile',
            'consumer' => 'resources/views/livewire/store/appointment-form.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'stars' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ShoppingComponentsTest.php',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-11',
        ],
    ],
    'unit-price' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/ShoppingComponentsTest.php',
            'specimen' => 'sg-l-unit-price',
            'consumer' => 'resources/views/store/product.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'unserved-country-contact' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-unserved-country-contact',
            'consumer' => 'resources/views/livewire/store/checkout-page.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'update-prompt' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-update-prompt',
            'consumer' => 'resources/views/components/store/layout.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'video-block' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/MediaComponentsTest.php',
            'specimen' => 'sg-l-video-block',
            'consumer' => 'resources/views/components/store/content-blocks.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'withdrawal-statement' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-withdrawal-statement',
            'consumer' => 'resources/views/livewire/store/order-return-panel.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'wizard-step' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-wizard-step',
            'consumer' => 'resources/views/livewire/store/product-wizard.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'image-viewer' => [
        'stable_since' => '1.5.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'consumer' => 'resources/views/components/store/gallery.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
    'zoomable' => [
        'stable_since' => '1.0.0',
        'evidence' => [
            'test' => 'tests/Feature/Storefront/DesignSystemV2/Integration/ComponentRenderEvidenceTest.php',
            'specimen' => 'sg-l-zoomable',
            'consumer' => 'resources/views/components/store/fabric-facts.blade.php',
            'reviewed' => '2026-12-05',
        ],
    ],
];
