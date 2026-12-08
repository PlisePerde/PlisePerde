@php
    $principles = [
        'sharp' => ['Sharp language', 'Square corners, one-pixel lines, no card shadows. Structure comes from the line grid, not from decoration.', 'Separate things with a 1px border and white space; keep radius at 0.', 'Round the corners, add a drop shadow to a card or stack three border colours.'],
        'app' => ['Mobile app feel', 'The phone is the main screen: a bottom tab bar, thumb-reach actions, sheets instead of pages that jump.', 'Put the main action within thumb reach and open choices in a bottom sheet.', 'Hide a key action in a hover menu or make a tap target smaller than 44px.'],
        'measure' => ['Made-to-measure clarity', 'Every price depends on width and height. Say what the number is for, and show the size it was calculated for.', 'Write "starting from" with the size the price covers, and confirm the measure before payment.', 'Show a bare price that changes silently when the size changes.'],
        'honest' => ['Honest prices', 'The price the customer sees is the price they pay: tax, delivery and discounts are visible before the last step.', 'Show the old price only with a real discount and say whether tax is included.', 'Add a fee on the last step or keep a crossed-out price that was never charged.'],
        'accessible' => ['Accessible by default', 'WCAG 2.2 AA is the floor. Keyboard, screen reader, zoom and reduced motion work without a special mode.', 'Give every field a visible label, a hint and an error that is linked to it.', 'Use a placeholder as the label or show an error by colour alone.'],
        'fast' => ['Fast by default', 'Server-rendered pages, prefetch on hover and touch, nothing that blocks the first paint.', 'Show a skeleton of the final layout while content loads.', 'Show a full-page spinner for something that takes less than a second.'],
        'turkish' => ['Turkish first', 'Turkish is the main language: the polite "siz" form, correct dotted and dotless i, labels in Title Case Each Word.', 'Write the Turkish text first and translate it as a native speaker would.', 'Upper-case a Turkish word with a plain string function or translate word by word.'],
        'job' => ['One component, one job', 'A component does one thing and is the only place that does it. Extend it with a prop, do not copy it.', 'Reuse the button, the field and the list row and extend them with a variant.', 'Paste the same markup into a second view with small changes.'],
    ];
    $durationLabels = ['--duration-fast' => 'Hover, press and colour feedback', '--duration-base' => 'Disclosure, fade and small movement', '--duration-sheet' => 'Sheets, drawers and page transitions'];
    $motionColumns = ['token' => 'Token', 'value' => 'Value', 'use' => 'Use'];
    $motionRows = [];
    foreach ($tokenGroups['duration'] ?? [] as $token => $tokenValue) {
        $motionRows[] = ['token' => $token, 'value' => $tokenValue, 'use' => $durationLabels[$token] ?? 'Reserved'];
    }
    foreach ($tokenGroups['ease'] ?? [] as $token => $tokenValue) {
        $motionRows[] = ['token' => $token, 'value' => $tokenValue, 'use' => 'The one easing curve of the shop'];
    }
    $countries = ['TR' => 'Türkiye (+90)', 'DE' => 'Germany (+49)'];
@endphp

<div class="flex flex-col gap-12" data-guidelines-principles>
    <section class="flex flex-col gap-4" aria-labelledby="gl-principles">
        <x-store.section-heading number="01" eyebrow="Principles" title="Design principles" />
        <p id="gl-principles" class="max-w-prose text-gray-700">Eight rules decide every design question of the shop. Each one has a live example built from the real components, and one thing to do and one thing to avoid.</p>
        <div class="flex flex-col gap-8">
            @foreach ($principles as $key => [$title, $rule, $do, $dont])
                <article class="grid grid-cols-1 gap-4 border border-gray-200 p-4 lg:grid-cols-2" data-principle="{{ $key }}">
                    <div class="flex min-w-0 flex-col gap-3 break-words">
                        <h3 class="heading-card">{{ $loop->iteration }}. {{ $title }}</h3>
                        <p class="text-gray-700">{{ $rule }}</p>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <p class="border border-success p-3 text-sm"><span class="mono-label block text-success">Do</span>{{ $do }}</p>
                            <p class="border border-danger p-3 text-sm"><span class="mono-label block text-danger">Do not</span>{{ $dont }}</p>
                        </div>
                    </div>
                    <div class="specimens flex flex-col gap-3 border border-gray-200 p-4" data-principle-example>
                        @switch($key)
                            @case('sharp')
                                <x-store.alert variant="success">Square corners and a single line.</x-store.alert>
                                <div class="flex flex-wrap gap-3">
                                    <x-store.button>Primary</x-store.button>
                                    <x-store.button variant="secondary">Secondary</x-store.button>
                                </div>
                                @break
                            @case('app')
                                <ul class="flex flex-col">
                                    <x-store.list-row title="Orders" description="Track what is in production" href="#main" icon="shopping-bag" />
                                    <x-store.list-row title="Measures" description="Saved sizes" href="#main" icon="squares-2x2" />
                                </ul>
                                @break
                            @case('measure')
                                <x-store.price :amount="$price" :starting-from="true" size="lg" />
                                <p class="text-sm text-gray-700">{{ __('store.starting_size', ['width' => 100, 'height' => 150]) }}</p>
                                @break
                            @case('honest')
                                <x-store.price :amount="$price" :compare-at="$compareAt" />
                                <x-store.stock-line />
                                @break
                            @case('accessible')
                                <x-store.field name="gl-principle-email" label="Email" hint="We send the order confirmation here." error="Enter an email address like name@example.com." required>
                                    <x-store.input name="gl-principle-email" type="email" hint="We send the order confirmation here." error="Enter an email address like name@example.com." />
                                </x-store.field>
                                @break
                            @case('fast')
                                <div class="grid grid-cols-2 gap-3">
                                    <x-store.skeleton variant="product-card" />
                                    <x-store.skeleton variant="product-card" />
                                </div>
                                @break
                            @case('turkish')
                                <p class="heading-section">{{ __('store.cart.title') }}</p>
                                <p class="text-gray-700">{{ __('store.checkout.billing_same') }}</p>
                                <p class="mono-label">İSTANBUL · ISPARTA · ışık</p>
                                @break
                            @default
                                <div class="flex flex-wrap items-center gap-3">
                                    <x-store.button size="sm">Button</x-store.button>
                                    <x-store.icon-button icon="x-mark" label="Close" variant="outline" />
                                    <x-store.badge>New</x-store.badge>
                                </div>
                        @endswitch
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="flex flex-col gap-4" aria-labelledby="gl-motion" data-guidelines-motion>
        <x-store.section-heading number="02" eyebrow="Motion" title="Motion" />
        <p id="gl-motion" class="max-w-prose text-gray-700">Motion explains a change; it never decorates. Use it for state feedback, for layers that enter and leave and for moving between pages. Nothing loops except a loading skeleton, and nothing moves when the visitor asks for reduced motion.</p>
        <x-store.data-table caption="Motion tokens" :columns="$motionColumns" :rows="$motionRows" :tabular="['token', 'value']" />
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <ul class="flex list-inside list-disc flex-col gap-1 text-gray-700">
                <li>Allowed: colour and fade on press, a sheet or drawer sliding in, a disclosure opening, a skeleton pulse, the page transition.</li>
                <li>Not allowed: parallax, auto-playing carousels, motion that starts without a user action, anything that delays a task.</li>
                <li>Reduced motion: transitions and animations drop to 0ms; the state still changes, only the travel disappears. Use <code class="tabular-nums">motion-safe:</code> for decoration and <code class="tabular-nums">motion-reduce:transition-none</code> for movement.</li>
                <li>View transitions: the app bar and tab bar keep their own name so they stay still while the page slides; forward, back and fade are set by the navigation direction.</li>
                <li>Anything that moves for more than five seconds needs a pause control (WCAG 2.2.2).</li>
            </ul>
            <div class="specimens flex flex-col gap-4 border border-gray-200 p-4" data-motion-demo>
                <p class="text-sm text-gray-700">Press, hover or focus a bar to see its duration.</p>
                <button type="button" class="group tap flex w-full flex-col gap-1 text-start">
                    <span class="mono-label">Fast · hover and press</span>
                    <span class="block h-2 w-full bg-gray-100"><span class="block h-2 w-0 bg-primary-600 transition-[width] duration-(--duration-fast) ease-(--ease-standard) motion-reduce:transition-none group-hover:w-full group-focus-visible:w-full group-active:w-full"></span></span>
                </button>
                <button type="button" class="group tap flex w-full flex-col gap-1 text-start">
                    <span class="mono-label">Base · disclosure and fade</span>
                    <span class="block h-2 w-full bg-gray-100"><span class="block h-2 w-0 bg-primary-600 transition-[width] duration-(--duration-base) ease-(--ease-standard) motion-reduce:transition-none group-hover:w-full group-focus-visible:w-full group-active:w-full"></span></span>
                </button>
                <button type="button" class="group tap flex w-full flex-col gap-1 text-start">
                    <span class="mono-label">Sheet · layers and pages</span>
                    <span class="block h-2 w-full bg-gray-100"><span class="block h-2 w-0 bg-primary-600 transition-[width] duration-(--duration-sheet) ease-(--ease-standard) motion-reduce:transition-none group-hover:w-full group-focus-visible:w-full group-active:w-full"></span></span>
                </button>
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-4" aria-labelledby="gl-iconography" data-guidelines-iconography>
        <x-store.section-heading number="03" eyebrow="Icons" title="Iconography" />
        <p id="gl-iconography" class="max-w-prose text-gray-700">Icons are inline Heroicons in the outline style, drawn with a 1.5px stroke in the current text colour. They support words; they do not replace them.</p>
        @include('store.styleguide.partials.icon-scale')
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="specimens flex flex-col gap-4 border border-gray-200 p-4">
                <h3 class="heading-card">Paired with text</h3>
                <div class="flex flex-wrap gap-3">
                    <x-store.button variant="secondary">Add To Cart <x-store.icon name="shopping-bag" size="sm" /></x-store.button>
                    <x-store.icon-button icon="trash" label="Remove the item" variant="outline" />
                </div>
            </div>
            <div class="flex flex-col gap-4">
                <ul class="flex list-inside list-disc flex-col gap-1 text-gray-700">
                    <li>Decorative: the icon sits next to a visible word, so it is hidden from assistive technology (<code class="tabular-nums">aria-hidden="true"</code>, the default of the icon component).</li>
                    <li>Meaningful and alone: pass a <code class="tabular-nums">label</code>; the icon becomes an image with that name. Prefer the icon button, which names itself.</li>
                    <li>Pair an icon with text for any action that is new, rare or risky. A bare icon is only for close, search, cart and other universal signs.</li>
                    <li>Never use colour as the only meaning: a success or danger icon always comes with a word.</li>
                    <li>Arrows that show direction mirror in right-to-left languages (<code class="tabular-nums">rtl:rotate-180</code>).</li>
                </ul>
                <div class="specimens flex flex-wrap items-center gap-6 border border-gray-200 p-4">
                    <span class="flex items-center gap-2 text-sm"><x-store.icon name="check-circle" size="sm" /> Decorative, hidden</span>
                    <span class="flex items-center gap-2 text-sm"><x-store.icon name="information-circle" size="sm" label="Information" /> Meaningful, labelled</span>
                </div>
            </div>
        </div>
    </section>
</div>
