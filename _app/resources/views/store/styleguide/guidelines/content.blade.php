@php
    $locale = app()->getLocale();
    $storeLine = static fn (string $key): ?string => trans()->has('store.'.$key) && is_string($line = trans('store.'.$key)) ? $line : null;
    $catalogue = [
        'Buttons' => ['cart.add', 'cart.go_to_cart', 'cart.remove', 'cart.undo', 'wizard.next', 'wizard.back', 'load_more', 'read_more', 'see_all', 'not_now', 'cookies.accept_all', 'cookies.reject_all', 'cookies.save', 'order_page.cancel_yes', 'order_page.cancel_keep', 'checkout.complete_payment', 'lookup.submit', 'favorites.add', 'update_action'],
        'Errors' => ['checkout.failed', 'checkout.unavailable', 'checkout.no_methods', 'checkout.contact_required', 'checkout.shipping_required', 'checkout.out_of_stock', 'wizard.incomplete', 'wizard.blocked', 'wizard.sold_out', 'wizard.not_enough_stock'],
        'Empty states' => ['cart.empty', 'checkout.empty', 'favorites.empty', 'coupon.empty', 'blog.empty', 'category_empty'],
        'Status and notices' => ['cart.added', 'cart.removed', 'in_stock', 'out_of_stock', 'cart.price_changed', 'cart.free_shipping_reached', 'wizard.price_updating', 'checkout.placing'],
    ];
    $catalogueColumns = ['group' => 'Group', 'key' => 'Key', 'text' => 'Text'];
    $catalogueRows = [];
    foreach ($catalogue as $group => $keys) {
        foreach ($keys as $key) {
            $text = $storeLine($key);

            if ($text !== null) {
                $catalogueRows[] = ['group' => $group, 'key' => 'store.'.$key, 'text' => $text];
            }
        }
    }
    $voiceColumns = ['trait' => 'Trait', 'rule' => 'Rule', 'example' => 'Example'];
    $voiceRows = [
        ['trait' => 'Turkish first', 'rule' => 'Write the Turkish text first; translate for meaning, never word by word.', 'example' => __('store.cart.title')],
        ['trait' => 'Polite', 'rule' => 'Address the customer as "siz", never "sen".', 'example' => __('store.checkout.billing_same')],
        ['trait' => 'Plain', 'rule' => 'One idea per sentence, everyday words, no jargon or slogans.', 'example' => __('store.cart.added')],
        ['trait' => 'Calm', 'rule' => 'No capital-letter shouting, no exclamation marks, no blame.', 'example' => __('store.checkout.failed')],
    ];
    $formatColumns = ['kind' => 'Kind', 'rule' => 'Rule', 'example' => 'Example'];
    $formatRows = [
        ['kind' => 'Money', 'rule' => 'Stored in minor units, always printed by the money formatter with the shop currency and the thousands separator of the language.', 'example' => 'See the prices below'],
        ['kind' => 'Date', 'rule' => 'Day, month, year with dots; the week starts on Monday.', 'example' => now()->setTimezone(config('regional.timezone'))->isoFormat('L')],
        ['kind' => 'Time', 'rule' => '24-hour clock in the shop time zone; never "am" and "pm".', 'example' => now()->setTimezone(config('regional.timezone'))->isoFormat('LT')],
        ['kind' => 'Size', 'rule' => 'Width × height in centimetres, width first, with a space either side of the sign.', 'example' => '100 × 150 cm'],
        ['kind' => 'Phone', 'rule' => 'Shown as the customer typed it; linked with the international form.', 'example' => '+90 212 000 00 00'],
    ];
    $inclusiveColumns = ['avoid' => 'Avoid', 'prefer' => 'Prefer', 'why' => 'Why'];
    $inclusiveRows = [
        ['avoid' => 'Dear Sir', 'prefer' => 'Dear customer', 'why' => 'No assumption about gender.'],
        ['avoid' => 'Invalid input, you entered it wrong', 'prefer' => 'Check the email address', 'why' => 'No blame, a next step.'],
        ['avoid' => 'Click here', 'prefer' => 'Read the delivery terms', 'why' => 'A link names its target and works by touch and keyboard.'],
        ['avoid' => 'See the red field', 'prefer' => 'Fix the email field', 'why' => 'Colour alone is not a message.'],
        ['avoid' => 'Normal people, handicapped', 'prefer' => 'People who use a screen reader', 'why' => 'Describe the need, not the person.'],
    ];
    $a11yColumns = ['area' => 'Area', 'rule' => 'Rule', 'enforced' => 'Enforced by'];
    $a11yRows = [
        ['area' => 'Keyboard', 'rule' => 'Only links and buttons take clicks; every button has a type; no content appears on hover alone.', 'enforced' => 'AccessibilityContractTest, NoHoverOnlyContentTest'],
        ['area' => 'Keyboard', 'rule' => 'Tabs, disclosures and dialogs follow the WAI-ARIA practices (arrow keys, Escape, expanded state).', 'enforced' => 'AccessibilityContractTest'],
        ['area' => 'Focus', 'rule' => 'Dialogs trap focus and give it back; the focus ring is a token and is always visible.', 'enforced' => 'AccessibilityContractTest, StyleguideTest'],
        ['area' => 'Contrast', 'rule' => 'Colours come only from the tokens, which are chosen for AA; form controls have a visible resting border.', 'enforced' => 'ControlStatesContractTest, BladeMarkupQualityTest'],
        ['area' => 'Target size', 'rule' => 'Every control is at least 44px through the tap utility.', 'enforced' => 'ControlStatesContractTest'],
        ['area' => 'Motion', 'rule' => 'Transitions and animations are switched off under reduced motion; decoration uses motion-safe.', 'enforced' => 'StyleguideTest, app.css reduced-motion rule'],
        ['area' => 'Screen reader', 'rule' => 'Icon-only controls have a name, pictures have alt text, fields have linked labels, errors are announced.', 'enforced' => 'AccessibilityContractTest, StorefrontImagesCarryTheirAttributesTest'],
        ['area' => 'Screen reader', 'rule' => 'Semantic markup: one h1, landmarks, no empty shells, no inline style or script.', 'enforced' => 'BladeMarkupQualityTest, NoInlineStyleInViewsTest'],
        ['area' => 'Language and direction', 'rule' => 'Classes use logical directions so a right-to-left language mirrors; Turkish text keeps its casing.', 'enforced' => 'StorefrontUsesLogicalDirectionsTest, LogicalCssDirectionTest, TurkishCaseFunctionsTest'],
        ['area' => 'Privacy', 'rule' => 'No form asks for card data.', 'enforced' => 'NoCardFieldsInFormsTest, NoCardDataStaticTest'],
    ];
@endphp

<div class="flex flex-col gap-12" data-guidelines-content>
    <section class="flex flex-col gap-4" aria-labelledby="gl-content" data-content-voice>
        <x-store.section-heading number="05" eyebrow="Content" title="Content design" />
        <p id="gl-content" class="max-w-prose text-gray-700">Words are part of the interface. They follow the Turkish writing rules of the project: labels in Title Case Each Word, messages in sentence case.</p>
        <h3 class="heading-card">Voice and tone</h3>
        <x-store.data-table caption="Voice and tone" :columns="$voiceColumns" :rows="$voiceRows" />
    </section>

    <section class="flex flex-col gap-4" aria-labelledby="gl-labels" data-content-labels>
        <h3 id="gl-labels" class="heading-card">Button labels</h3>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <ul class="flex list-inside list-disc flex-col gap-1 text-gray-700">
                <li>Start with a verb and say what happens: "Add To Cart", not "OK" or "Submit".</li>
                <li>A label (button, heading, field name) capitalises every word in Turkish: "Tümünü Kabul Et". Conjunctions stay lower case.</li>
                <li>A message (error, hint, notice) is a sentence: one capital, a full stop.</li>
                <li>Two to four words; the same action has the same label everywhere.</li>
                <li>A button that destroys says so: "Cancel Order", not "Yes".</li>
            </ul>
            <div class="specimens flex flex-wrap items-start gap-3 border border-gray-200 p-4">
                <x-store.button>{{ __('store.cart.add') }}</x-store.button>
                <x-store.button variant="secondary">{{ __('store.cookies.save') }}</x-store.button>
                <x-store.button variant="danger">{{ __('store.order_page.cancel_yes') }}</x-store.button>
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-4" aria-labelledby="gl-messages" data-content-messages>
        <h3 id="gl-messages" class="heading-card">Error messages and empty states</h3>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="flex flex-col gap-3">
                <p class="text-gray-700"><span class="mono-label">Error formula</span><br>What happened, then how to fix it, without blame: "The email address is missing the @ sign. Check it and try again."</p>
                <x-store.alert variant="danger">{{ __('store.checkout.failed') }}</x-store.alert>
                <p class="border border-danger p-3 text-sm"><span class="mono-label block text-danger">Do not</span>Invalid input! You made a mistake.</p>
            </div>
            <div class="flex flex-col gap-3">
                <p class="text-gray-700"><span class="mono-label">Empty-state formula</span><br>A heading that says what is missing, one sentence on why or what to do, and one action.</p>
                <x-store.empty-state :title="__('store.favorites.empty')" description="Tap the heart on a product to keep it here.">
                    <x-store.button href="#main" variant="secondary">{{ __('store.see_all', ['name' => 'Pleated Blinds']) }}</x-store.button>
                </x-store.empty-state>
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-4" aria-labelledby="gl-formats" data-content-formats>
        <h3 id="gl-formats" class="heading-card">Numbers, dates and money</h3>
        <x-store.data-table caption="Formats" :columns="$formatColumns" :rows="$formatRows" :tabular="['example']" />
        <div class="specimens flex flex-wrap items-center gap-6 border border-gray-200 p-4">
            <x-store.price :amount="$price" />
            <x-store.price :amount="$priceWithFraction" />
            <x-store.price :amount="$price" :compare-at="$compareAt" />
        </div>
    </section>

    <section class="flex flex-col gap-4" aria-labelledby="gl-inclusive" data-content-inclusive>
        <h3 id="gl-inclusive" class="heading-card">Inclusive language</h3>
        <x-store.data-table caption="Inclusive language" :columns="$inclusiveColumns" :rows="$inclusiveRows" />
    </section>

    <section class="flex flex-col gap-4" aria-labelledby="gl-microcopy" data-content-microcopy>
        <h3 id="gl-microcopy" class="heading-card">Microcopy catalogue</h3>
        <p class="max-w-prose text-gray-700">Every line below is read from the language file of the current locale when this page is drawn, so it can never drift from the shop.</p>
        <x-store.data-table caption="Microcopy catalogue" :columns="$catalogueColumns" :rows="$catalogueRows" :tabular="['key']" />
    </section>

    <section class="flex flex-col gap-4" aria-labelledby="gl-a11y" data-content-accessibility>
        <x-store.section-heading number="06" eyebrow="Accessibility" title="Accessibility checklist" />
        <p id="gl-a11y" class="max-w-prose text-gray-700">WCAG 2.2 AA, checked by the tests named in the last column. A rule without a test is a review item.</p>
        <x-store.data-table caption="Accessibility checklist" :columns="$a11yColumns" :rows="$a11yRows" :tabular="['enforced']" />
    </section>
</div>
