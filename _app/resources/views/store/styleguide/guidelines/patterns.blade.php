@php
    $patterns = [
        'address' => ['Ask for an address', 'The customer must tell us where to deliver, and a long free-text box invites mistakes.', 'Delivery and billing addresses in checkout, appointments and the account.', ['Group the fields in one fieldset with a legend.', 'Use autocomplete tokens so the phone fills the address.', 'Ask for province, then district; never ask for the country twice.'], 'Ask for the minimum: province, district, street line, postal code.', 'Split the street line into five boxes or demand a format the customer cannot guess.'],
        'phone' => ['Ask for a phone number', 'Phone numbers come in many formats and the courier needs one that works.', 'Delivery contact, appointments and SMS consent.', ['Country code in its own select with a visible name, the number in a tel input.', 'The hint says what the number is used for.', 'The label is linked to both parts.'], 'Let the country select default to the shop country and accept spaces.', 'Reject a number because it has a space or a leading zero.'],
        'card' => ['Ask for card payment info', 'Card data is dangerous to hold. This application never receives a card number, expiry date or security code.', 'The card step of the payment page.', ['The card form is a frame drawn by the payment provider (iyzico or PayTR hosted fields); our page only holds the frame and the result.', 'Never add a card input, a card property or a card validation rule; an architecture test fails the build if one appears.', 'Name the provider frame for screen readers and announce the result in a live region.'], 'Say that the card details go straight to the payment provider.', 'Copy card data into our form, our logs or our analytics events.'],
        'date' => ['Ask for a date', 'A date picker is hard on a phone and for a screen reader; a known date such as a delivery wish is easier to type.', 'Requested delivery date, appointment date.', ['Three labelled boxes (day, month, year) in one fieldset, numeric keyboard.', 'The hint shows an example in the regional format.', 'Accept one or two digits and tell the customer the earliest date.'], 'Use day, month and year boxes for a date the customer knows.', 'Use a calendar widget for a date of birth or hide the format.'],
        'validation' => ['Validation and recovering from errors', 'People make mistakes; the page has to say what, where and how to fix it.', 'Any form the server checks.', ['The summary is first on the page, takes focus and links to each failed field.', 'Each field repeats its own message with an error prefix for screen readers and aria-invalid.', 'Keep what the customer typed.'], 'Write what to do: "Enter an email address like name@example.com."', 'Clear the form, blame the customer or show only a red border.'],
        'review' => ['Check your answers (order review)', 'Before the customer pays they need one place to see everything they chose, with a way back to each part.', 'Last step before payment.', ['One list row per answer with a change link whose name says what it changes.', 'Show the total, tax and delivery in the same place.', 'The submit button says what happens next.'], 'Show the measures and the price they apply to.', 'Hide a fee or ask for new information on this page.'],
        'confirmation' => ['Confirmation page', 'After an order the customer wants proof and the next step.', 'After payment, after a form that sends something.', ['One h1 that says what happened, a success message and the reference number.', 'Explain what happens next and when.', 'Do not rely on a toast; the page stays.'], 'Give the order number in a mono font that is easy to copy.', 'Send the customer back to the home page without a receipt.'],
        'empty' => ['Empty states', 'A list with nothing in it looks broken unless it says why and what to do.', 'Empty cart, no search results, no favourites.', ['A short heading, one sentence and one action.', 'The heading is a real heading so screen reader users can find it.', 'Offer a way out, not an apology.'], 'Say what is missing and offer the next step.', 'Show a blank area or only the word "Empty".'],
        'loading' => ['Loading states', 'Waiting without feedback feels like failure.', 'Any content that is not there at first paint.', ['Skeleton: for content whose shape is known (cards, images).', 'Spinner: for an action of unknown length, with a text name.', 'Progress bar: for something with a measurable end.', 'The busy region carries aria-busy; the pulse stops under reduced motion.'], 'Match the skeleton to the final layout.', 'Show a spinner for a known list or leave the page blank.'],
        'error-page' => ['Not found and error pages', 'The page a visitor wanted is gone or broken.', '404, 410, 419, 429, 500.', ['Say what happened in plain words and give two ways on: home and search.', 'Show the error code in a mono label for support.', 'For 500 show a reference code, never a stack trace.'], 'Point to the category the visitor probably wanted.', 'Show a dead end or a technical message.'],
        'maintenance' => ['Service unavailable and maintenance', 'The shop is down on purpose or by accident and customers worry about their orders.', 'Maintenance mode, 503.', ['Reassure first: orders are safe.', 'Give the status, the expected return and a way to contact us.', 'Send a retry hint so crawlers and browsers wait.'], 'Give a time to come back.', 'Show only "Down".'],
        'cookies' => ['Cookie consent', 'Analytics and marketing cookies need an informed choice.', 'First visit and the preferences page.', ['Accept and reject have the same weight and the same place.', 'The text names the categories; necessary cookies need no consent.', 'The choice is changeable at any time.'], 'Make "reject all" as easy as "accept all".', 'Pre-tick a category or hide the reject button.'],
        'consent' => ['Consent checkboxes', 'Marketing messages need explicit, separate permission.', 'Checkout, sign-up, forms.', ['One checkbox per channel, unticked, phrased as "I want to receive".', 'Consent is never required to buy.', 'Link the privacy notice next to the choice.'], 'Ask for each channel separately.', 'Bundle consent with the terms or pre-tick it.'],
        'destructive' => ['Destructive action confirmation', 'Removing or cancelling something cannot always be undone.', 'Cancel an order, delete a saved measure.', ['A dialog with a heading that names the action and two buttons: the safe one first.', 'Focus moves into the dialog and returns to the button on close; Escape closes it.', 'Prefer undo over confirmation when the action is cheap to reverse.'], 'Name what will be lost and use the danger button for the confirm.', 'Ask "Are you sure?" with OK and Cancel.'],
        'wizard' => ['Step-by-step flow', 'A long form is overwhelming; steps make it a path.', 'Checkout and the measure wizard.', ['Every step has a number, a title and a state; a locked step says why.', 'Without JavaScript all steps are on the page in order.', 'The step in progress is announced.'], 'Show how many steps are left.', 'Open all steps at once or hide the way back.'],
        'filters' => ['Filters on a phone', 'Filters take the whole screen on a phone.', 'Category and search lists.', ['A single button opens a bottom sheet; active filters stay visible as chips.', 'The sheet traps focus, closes with Escape and has an apply button.', 'Each chip removes its own filter and its name says so.'], 'Show how many results the filters give.', 'Put a long filter list above the products on a phone.'],
        'search' => ['Search with suggestions', 'People type what they remember; suggestions get them there faster.', 'The header search.', ['A combobox: the input owns the list, arrow keys move through options, Enter picks one.', 'Group suggestions (popular, recent) and say how many there are.', 'Never move focus out of the input.'], 'Show popular searches before the visitor types.', 'Open a list that a keyboard cannot reach.'],
    ];
    $countries = ['TR' => 'Türkiye (+90)', 'DE' => 'Germany (+49)'];
    $provinces = ['34' => 'Istanbul', '06' => 'Ankara'];
    $reviewRows = [['Contact', 'name@example.com'], ['Delivery address', 'Istanbul, Kadikoy'], ['Measure', '100 × 150 cm']];
    $summaryMessages = ['gl-email' => 'Enter an email address like name@example.com.'];
    $retryText = __('maintenance.retry_value', ['minutes' => 15]);
    $suggestions = ['white pleated blind', 'blackout pleated blind', 'pleated blind measure'];
@endphp

<div class="flex flex-col gap-12" data-guidelines-patterns>
    <section class="flex flex-col gap-4" aria-labelledby="gl-patterns">
        <x-store.section-heading number="04" eyebrow="Patterns" title="Patterns" />
        <p id="gl-patterns" class="max-w-prose text-gray-700">A pattern solves one recurring problem the same way everywhere. Each one names the problem, says when to use it, shows a live example made of the real components, lists the accessibility notes and gives one thing to do and one thing to avoid.</p>
        <ol class="grid gap-x-6 gap-y-1 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($patterns as $key => $pattern)
                <li><x-store.link :href="'#gl-pattern-'.$key" class="tap inline-flex items-center underline">{{ $pattern[0] }}</x-store.link></li>
            @endforeach
        </ol>
    </section>

    @foreach ($patterns as $key => [$title, $problem, $when, $notes, $do, $dont])
        <section id="gl-pattern-{{ $key }}" class="grid gap-4 border border-gray-200 p-4 lg:grid-cols-2" aria-labelledby="gl-pattern-{{ $key }}-title" data-pattern="{{ $key }}">
            <div class="flex min-w-0 flex-col gap-3 break-words">
                <h3 id="gl-pattern-{{ $key }}-title" class="heading-card">{{ $title }}</h3>
                <dl class="flex flex-col gap-2 text-gray-700">
                    <div><dt class="mono-label">Problem</dt><dd>{{ $problem }}</dd></div>
                    <div><dt class="mono-label">When to use</dt><dd>{{ $when }}</dd></div>
                </dl>
                <div>
                    <p class="mono-label">Accessibility</p>
                    <ul class="list-inside list-disc text-gray-700">
                        @foreach ($notes as $note)
                            <li>{{ $note }}</li>
                        @endforeach
                    </ul>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <p class="border border-success p-3 text-sm"><span class="mono-label block text-success">Do</span>{{ $do }}</p>
                    <p class="border border-danger p-3 text-sm"><span class="mono-label block text-danger">Do not</span>{{ $dont }}</p>
                </div>
            </div>
            <div class="flex min-w-0 flex-col gap-4 border border-gray-200 p-4" data-pattern-example>
                @switch($key)
                    @case('address')
                        <x-store.fieldset :legend="__('store.checkout.address')" name="gl-address">
                            <x-store.field name="gl-province" :label="__('store.checkout.province')"><x-store.select name="gl-province" :options="$provinces" autocomplete="address-level1" /></x-store.field>
                            <x-store.field name="gl-district" :label="__('store.checkout.district')"><x-store.input name="gl-district" autocomplete="address-level2" /></x-store.field>
                            <x-store.field name="gl-street" :label="__('store.checkout.address_line')"><x-store.input name="gl-street" autocomplete="street-address" /></x-store.field>
                            <x-store.field name="gl-postal" :label="__('store.checkout.postal_code')"><x-store.input name="gl-postal" inputmode="numeric" autocomplete="postal-code" class="max-w-40" /></x-store.field>
                        </x-store.fieldset>
                        @break
                    @case('phone')
                        <x-store.field name="gl-phone" :label="__('store.checkout.phone')" hint="We call only about the delivery.">
                            <x-store.phone-input name="gl-phone" :countries="$countries" country="TR" hint="We call only about the delivery." />
                        </x-store.field>
                        @break
                    @case('card')
                        <x-store.fieldset :legend="__('store.checkout.card_method')" boxed>
                            <div class="flex flex-col gap-2" role="group" aria-label="Payment provider frame">
                                <span class="mono-label">Provider-hosted field</span>
                                <span class="blueprint flex h-11 items-center border border-dashed border-gray-500 px-3 text-sm text-gray-600">The provider draws the card fields here</span>
                                <span class="blueprint flex h-11 items-center border border-dashed border-gray-500 px-3 text-sm text-gray-600">Expiry and security code live in the same frame</span>
                            </div>
                            <x-store.alert>Card details go straight to the payment provider. This shop never sees or stores them.</x-store.alert>
                            <p class="text-sm text-gray-700" role="status" aria-live="polite">The result of the payment appears here.</p>
                        </x-store.fieldset>
                        @break
                    @case('date')
                        <x-store.fieldset :legend="__('store.checkout.requested_date')" name="gl-date" hint="For example 27 3 2027">
                            <div class="flex flex-wrap gap-3">
                                <x-store.field name="gl-day" label="Day" class="w-20"><x-store.input name="gl-day" inputmode="numeric" autocomplete="off" /></x-store.field>
                                <x-store.field name="gl-month" label="Month" class="w-20"><x-store.input name="gl-month" inputmode="numeric" autocomplete="off" /></x-store.field>
                                <x-store.field name="gl-year" label="Year" class="w-28"><x-store.input name="gl-year" inputmode="numeric" autocomplete="off" /></x-store.field>
                            </div>
                        </x-store.fieldset>
                        @break
                    @case('validation')
                        <x-store.error-summary :messages="$summaryMessages" />
                        <x-store.field name="gl-email" :label="__('store.checkout.email')" error="Enter an email address like name@example.com." required>
                            <x-store.input name="gl-email" type="email" autocomplete="email" error="Enter an email address like name@example.com." value="name.example.com" />
                        </x-store.field>
                        <x-store.button class="self-start">{{ __('store.checkout.complete_payment') }}</x-store.button>
                        @break
                    @case('review')
                        <ul class="flex flex-col">
                            @foreach ($reviewRows as [$rowTitle, $rowMeta])
                                <x-store.list-row :title="$rowTitle" :meta="$rowMeta" href="#main" />
                            @endforeach
                        </ul>
                        <div class="flex items-center justify-between gap-4 border-t border-gray-900 pt-3"><span class="mono-label">{{ __('store.checkout.total') }}</span><x-store.price :amount="$price" size="lg" /></div>
                        <x-store.button class="self-start">{{ __('store.checkout.complete_payment') }}</x-store.button>
                        @break
                    @case('confirmation')
                        <h4 class="heading-section">Thank you, your order is placed</h4>
                        <x-store.alert variant="success">Your payment was received. A confirmation is on its way to your email.</x-store.alert>
                        <p class="text-sm text-gray-700">Order number <span class="tabular-nums text-gray-950">AB12-3456</span></p>
                        <ul class="flex flex-col">
                            <x-store.list-row title="Production starts" description="We cut your blind to size" meta="3 working days" icon="scissors" />
                            <x-store.list-row title="Delivery" description="We send a tracking link" icon="truck" />
                        </ul>
                        @break
                    @case('empty')
                        <x-store.empty-state :title="__('store.cart.empty')" description="Add a blind and it waits here for you.">
                            <x-store.button href="#main">{{ __('store.home.cta') }}</x-store.button>
                        </x-store.empty-state>
                        <x-store.empty-state title="No results for your search" description="Check the spelling or try a shorter word." />
                        @break
                    @case('loading')
                        <div class="grid grid-cols-2 gap-3" aria-busy="true">
                            <x-store.skeleton variant="product-card" />
                            <x-store.skeleton variant="product-card" />
                        </div>
                        <x-store.inline-loading text="Calculating the price" />
                        <x-store.progress-bar id="gl-upload" label="Uploading" :value="60" />
                        @break
                    @case('error-page')
                        <x-store.empty-state :title="__('errors.404.title')" :description="__('errors.404.description')">
                            <p class="mono-label pb-3">{{ __('errors.label', ['code' => 404]) }}</p>
                            <div class="flex flex-wrap justify-center gap-3">
                                <x-store.button href="#main">Home</x-store.button>
                                <x-store.button href="#main" variant="secondary">{{ __('store.search') }}</x-store.button>
                            </div>
                        </x-store.empty-state>
                        @break
                    @case('maintenance')
                        <x-store.alert variant="warning">{{ __('maintenance.orders_safe') }}</x-store.alert>
                        <ul class="flex flex-col">
                            <x-store.list-row :title="__('maintenance.status_label')" :meta="__('maintenance.status_value')" />
                            <x-store.list-row :title="__('maintenance.retry_label')" :meta="$retryText" />
                        </ul>
                        @break
                    @case('cookies')
                        <x-store.info-panel :title="__('store.cookies.title')">
                            <p>{{ __('store.cookies.text') }}</p>
                            <x-slot:actions>
                                <x-store.button variant="secondary">{{ __('store.cookies.reject_all') }}</x-store.button>
                                <x-store.button variant="secondary">{{ __('store.cookies.manage') }}</x-store.button>
                                <x-store.button variant="secondary">{{ __('store.cookies.accept_all') }}</x-store.button>
                            </x-slot:actions>
                        </x-store.info-panel>
                        @break
                    @case('consent')
                        <x-store.fieldset legend="Communication preferences" hint="Optional. You can change this at any time." gap="gap-1">
                            <x-store.checkbox name="gl-consent-email" :label="__('store.consent.email')" />
                            <x-store.checkbox name="gl-consent-sms" :label="__('store.consent.sms')" />
                            <x-store.checkbox name="gl-consent-whatsapp" :label="__('store.consent.whatsapp')" />
                        </x-store.fieldset>
                        @break
                    @case('destructive')
                        <x-store.button variant="danger" class="self-start" x-data x-on:click="$dispatch('open-gl-confirm')">{{ __('store.order_page.cancel') }}</x-store.button>
                        <x-store.modal name="gl-confirm" :title="__('store.order_page.cancel')">
                            <p class="text-gray-700">{{ __('store.order_page.cancel_confirm') }}</p>
                            <div class="flex flex-wrap gap-3 pt-4">
                                <x-store.button variant="secondary" x-data x-on:click="$dispatch('close-gl-confirm')">{{ __('store.order_page.cancel_keep') }}</x-store.button>
                                <x-store.button variant="danger">{{ __('store.order_page.cancel_yes') }}</x-store.button>
                            </div>
                        </x-store.modal>
                        @break
                    @case('wizard')
                        <x-store.checkout-stage number="1" title="Contact" :open="true">
                            <x-store.field name="gl-step-email" :label="__('store.checkout.email')"><x-store.input name="gl-step-email" type="email" autocomplete="email" /></x-store.field>
                        </x-store.checkout-stage>
                        <x-store.checkout-stage number="2" title="Delivery"><x-store.field name="gl-step-city" :label="__('store.checkout.district')"><x-store.input name="gl-step-city" /></x-store.field></x-store.checkout-stage>
                        <x-store.checkout-stage number="3" title="Payment"><x-store.field name="gl-step-note" :label="__('store.checkout.note')"><x-store.input name="gl-step-note" /></x-store.field></x-store.checkout-stage>
                        @break
                    @case('filters')
                        <div class="flex flex-wrap items-center gap-2">
                            <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-gl-filters')"><x-store.icon name="funnel" size="sm" /> Filters</x-store.button>
                            <x-store.filter-chip label="White" />
                            <x-store.filter-chip label="Blackout" />
                        </div>
                        <x-store.bottom-sheet name="gl-filters" title="Filters">
                            <x-store.filter-group label="Colour">
                                <x-store.checkbox name="gl-filter-colour" value="white" label="White" count="12" />
                                <x-store.checkbox name="gl-filter-colour" value="grey" label="Grey" count="8" />
                            </x-store.filter-group>
                            <x-store.button class="mt-4 w-full" x-data x-on:click="$dispatch('close-gl-filters')">Show 20 Products</x-store.button>
                        </x-store.bottom-sheet>
                        @break
                    @default
                        <x-store.combobox name="gl-search" :label="__('store.search')" :options="array_combine($suggestions, $suggestions)" text="pleated" />
                @endswitch
            </div>
        </section>
    @endforeach
</div>
