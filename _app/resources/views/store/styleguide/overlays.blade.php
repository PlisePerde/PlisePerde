@php
    $steps = [
        ['label' => 'Measure', 'state' => 'complete'],
        ['label' => 'Fabric', 'state' => 'complete'],
        ['label' => 'Delivery address', 'description' => 'Postcode is missing', 'state' => 'invalid'],
        ['label' => 'Payment', 'state' => 'current'],
        ['label' => 'Confirmation', 'state' => 'incomplete'],
        ['label' => 'Invoice', 'state' => 'disabled'],
    ];
    $people = [
        ['name' => 'Ayşe Yılmaz', 'status' => 'online'],
        ['name' => 'İsmail Öz'],
        ['name' => 'Mehmet Kaya', 'status' => 'busy'],
        ['name' => 'Zeynep Demir'],
        ['name' => 'Ali Çelik'],
    ];
    $tree = [
        ['id' => 'pleated', 'label' => 'Pleated Blinds', 'href' => '#pleated', 'children' => [
            ['id' => 'white', 'label' => 'White', 'href' => '#white'],
            ['id' => 'blackout', 'label' => 'Blackout', 'href' => '#blackout', 'children' => [
                ['id' => 'blackout-grey', 'label' => 'Grey blackout', 'href' => '#blackout-grey'],
                ['id' => 'blackout-cream', 'label' => 'Cream blackout with a very long name that has to be cut', 'href' => '#blackout-cream'],
            ]],
            ['id' => 'garden', 'label' => 'Garden (soon)', 'disabled' => true],
        ]],
        ['id' => 'roller', 'label' => 'Roller Blinds', 'collapsed' => true, 'children' => [
            ['id' => 'day-night', 'label' => 'Day and night'],
        ]],
        ['id' => 'accessories', 'label' => 'Accessories'],
    ];
    $columns = ['name' => 'Fabric', 'width' => 'Width', 'price' => 'Price'];
    $rows = [
        ['id' => 'a', 'name' => 'White blackout', 'width' => '200 cm', 'price' => '1.250,00'],
        ['id' => 'b', 'name' => 'Cream sheer with a name long enough to wrap on a phone', 'width' => '160 cm', 'price' => '980,00'],
        ['id' => 'c', 'name' => 'Grey linen', 'width' => '', 'price' => '1.490,00'],
    ];
    $facts = [
        ['term' => 'Delivery', 'description' => 'Within 7 working days'],
        ['term' => 'Warranty', 'description' => 'Two years, covering the mechanism and the fabric'],
    ];
@endphp

<div class="specimen-groups" data-styleguide-overlays>
    <section class="flex flex-col gap-6" aria-labelledby="sg-dialog-sizes">
        <h3 id="sg-dialog-sizes" class="heading-card">Dialog sizes</h3>
        <p class="max-w-prose text-sm text-text-body">The one dialog behind modal, bottom sheet and drawer: sizes sm to xl. Escape, the close button and a press on the backdrop close it and the focus returns.</p>
        <div class="flex flex-wrap gap-action">
            @foreach (['sm', 'md', 'lg', 'xl'] as $dialogSize)
                <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-sg-dialog-{{ $dialogSize }}')">Dialog {{ $dialogSize }}</x-store.button>
                <x-store.dialog name="sg-dialog-{{ $dialogSize }}" title="Dialog {{ $dialogSize }}" :size="$dialogSize"><p class="type-body">A dialog of size {{ $dialogSize }}.</p></x-store.dialog>
            @endforeach
            <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-sg-dialog-sheet-drawer')">Sheet drawer with actions</x-store.button>
            <x-store.dialog name="sg-dialog-sheet-drawer" title="Sheet drawer" variant="sheet-drawer">
                <p class="type-body">A bottom sheet on a phone and a drawer on a wide screen. A Livewire view gives close and owns the open state, as the mini cart does.</p>
                <x-slot:footer><x-store.button class="w-full" x-on:click="hide()">Continue</x-store.button></x-slot:footer>
            </x-store.dialog>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-tooltip">
        <h3 id="sg-tooltip" class="heading-card">Tooltip</h3>
        <p class="max-w-prose text-sm text-gray-700">A short hint that describes its control. It opens on hover and on focus, stays open while the pointer is on it, closes on Escape, and a tap toggles it on a touch screen. Use it for a name or a hint, never for something the person must read: that goes in a toggletip or on the page.</p>
        <div class="specimens">
            <div class="flex flex-wrap items-center gap-16 py-10">
                <x-store.tooltip id="sg-tip-top" text="Opens above (default)"><x-store.button variant="secondary">Top</x-store.button></x-store.tooltip>
                <x-store.tooltip id="sg-tip-bottom" text="Opens below" placement="bottom"><x-store.button variant="secondary">Bottom</x-store.button></x-store.tooltip>
                <x-store.tooltip id="sg-tip-start" text="Opens before the control" placement="start"><x-store.button variant="secondary">Start</x-store.button></x-store.tooltip>
                <x-store.tooltip id="sg-tip-end" text="Opens after the control" placement="end"><x-store.button variant="secondary">End</x-store.button></x-store.tooltip>
            </div>
            <div class="flex flex-wrap items-center gap-6 py-4">
                <x-store.tooltip id="sg-tip-long" text="A longer hint wraps inside a narrow box instead of running off the screen, so it stays readable on a phone."><x-store.button variant="secondary">Long text</x-store.button></x-store.tooltip>
                <x-store.tooltip id="sg-tip-disabled" text="Why it is unavailable: choose a size first"><span class="tap inline-flex items-center border border-gray-300 px-4 text-sm text-gray-500" tabindex="0" aria-disabled="true">Disabled control</span></x-store.tooltip>
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-toggletip">
        <h3 id="sg-toggletip" class="heading-card">Toggletip</h3>
        <p class="max-w-prose text-sm text-gray-700">A hint opened by a press, for text that matters or that a touch screen must reach. The button keeps the focus, the text is announced once by a live region, Escape or a press outside closes it.</p>
        <div class="specimens">
            <div class="flex flex-wrap items-center gap-6 py-10">
                <span class="text-sm">Fabric weight</span>
                <x-store.toggletip id="sg-toggle-1" text="Grams per square metre; heavier fabric blocks more light." />
                <span class="text-sm">Top end</span>
                <x-store.toggletip id="sg-toggle-2" text="Aligned to the end edge, so it stays on the screen." placement="bottom-end" />
                <span class="text-sm">Above</span>
                <x-store.toggletip id="sg-toggle-3" text="Opens above the button." placement="top-start" />
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-popover">
        <h3 id="sg-popover" class="heading-card">Popover</h3>
        <p class="max-w-prose text-sm text-gray-700">An anchored panel with a title, a body and actions. The focus moves into it, Escape and a press outside close it and the focus returns to the button. It does not trap the focus: a modal dialog does that.</p>
        <div class="specimens">
            <div class="flex flex-wrap items-start gap-6 pb-48">
                <x-store.popover id="sg-pop-1" label="Delivery options" title="Delivery options">
                    <p>Choose how the order reaches you.</p>
                    <x-slot:actions>
                        <x-store.button variant="secondary" size="sm">Cancel</x-store.button>
                        <x-store.button variant="dark" size="sm">Apply</x-store.button>
                    </x-slot:actions>
                </x-store.popover>
                <x-store.popover id="sg-pop-2" label="End aligned" title="Aligned to the end" placement="bottom-end">
                    <p>The panel opens toward the start, so it never leaves the screen on a phone.</p>
                </x-store.popover>
                <x-store.popover id="sg-pop-3" label="Above" title="Opens above" placement="top-start">
                    <p>Placed above the button.</p>
                </x-store.popover>
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-progress-bar">
        <h3 id="sg-progress-bar" class="heading-card">Progress Bar</h3>
        <p class="max-w-prose text-sm text-gray-700">The native progress element, so the role and the value are the browser's own. Determinate with a percentage, indeterminate without a value, three sizes, and finished and failed states told in words and an icon.</p>
        <div class="specimens max-w-xl">
            <x-store.progress-bar id="sg-bar-1" label="Uploading photo" :value="45" helper="9 of 20 MB" />
            <x-store.progress-bar id="sg-bar-0" label="Empty" :value="0" />
            <x-store.progress-bar id="sg-bar-2" label="Preparing your order" />
            <x-store.progress-bar id="sg-bar-3" label="Small" :value="30" size="small" />
            <x-store.progress-bar id="sg-bar-4" label="Large" :value="70" size="large" />
            <x-store.progress-bar id="sg-bar-5" label="Upload finished" :value="100" state="success" />
            <x-store.progress-bar id="sg-bar-6" label="Upload with a very long file name that has to wrap on a phone screen" :value="60" state="error" helper="The connection was lost" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-progress-indicator">
        <h3 id="sg-progress-indicator" class="heading-card">Progress Indicator</h3>
        <p class="max-w-prose text-sm text-gray-700">Where the person is in a process of known length: complete, current, incomplete, invalid and disabled steps, in a row or in a column. It only shows progress. The wizard step and the checkout stage are the working parts of the product page and the payment page and keep their own markup.</p>
        <div class="specimens">
            <x-store.progress-indicator label="Order steps, horizontal" :steps="$steps" />
            <div class="max-w-sm">
                <x-store.progress-indicator label="Order steps, vertical" :steps="$steps" orientation="vertical" />
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-inline-loading">
        <h3 id="sg-inline-loading" class="heading-card">Inline Loading and Spinner</h3>
        <p class="max-w-prose text-sm text-gray-700">A status line for work beside a control. It is a live region: a change of state is read out politely, a failure at once. The spinner stands still as an arc when motion is reduced.</p>
        <div class="specimens">
            <x-store.inline-loading />
            <x-store.inline-loading state="finished" />
            <x-store.inline-loading state="error" />
            <x-store.inline-loading text="Saving your configuration, this can take a few seconds when the connection is slow" />
            <div class="flex items-center gap-4">
                <x-store.spinner size="size-4" label="Loading" />
                <x-store.spinner size="size-6" label="Loading" />
                <x-store.spinner size="size-10" label="Loading" />
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-tag">
        <h3 id="sg-tag" class="heading-card">Tag</h3>
        <p class="max-w-prose text-sm text-gray-700">A short label of a thing an item has. A badge states a status of the item (new, sale), a filter chip is one removable search filter, an option pill is one choice in a set; a tag is a free attribute that can also be switched on or taken away.</p>
        <div class="specimens">
            <x-store.tag-group label="Static, all colours">
                <x-store.tag label="Neutral" />
                <x-store.tag label="Info" variant="info" />
                <x-store.tag label="Success" variant="success" />
                <x-store.tag label="Warning" variant="warning" />
                <x-store.tag label="Danger" variant="danger" />
                <x-store.tag label="Small" size="sm" />
            </x-store.tag-group>
            <x-store.tag-group label="Selectable">
                <x-store.tag label="Blackout" selectable />
                <x-store.tag label="Selected" selectable :selected="true" />
                <x-store.tag label="Sheer" selectable />
            </x-store.tag-group>
            <x-store.tag-group label="Dismissible">
                <x-store.tag label="Grey" dismissible />
                <x-store.tag label="Cream" variant="info" dismissible />
                <x-store.tag label="Linen" variant="success" dismissible />
            </x-store.tag-group>
            <x-store.tag-group label="Long text" class="max-w-48">
                <x-store.tag label="A very long tag label that has to be cut with an ellipsis" />
                <x-store.tag label="Another very long dismissible tag label" dismissible />
            </x-store.tag-group>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-avatar">
        <h3 id="sg-avatar" class="heading-card">Avatar</h3>
        <p class="max-w-prose text-sm text-gray-700">A picture or, when there is none or it fails to load, the initials set by the Turkish-safe text helper. Five sizes, a status dot that is also in the spoken name, and a group that counts the rest as +N.</p>
        <div class="specimens">
            <div class="flex flex-wrap items-center gap-4">
                <x-store.avatar name="İsmail Öz" size="xs" />
                <x-store.avatar name="İsmail Öz" size="sm" />
                <x-store.avatar name="İsmail Öz" />
                <x-store.avatar name="İsmail Öz" size="lg" />
                <x-store.avatar name="İsmail Öz" size="xl" />
            </div>
            <div class="flex flex-wrap items-center gap-4">
                <x-store.avatar name="Ayşe Yılmaz" status="online" />
                <x-store.avatar name="Ayşe Yılmaz" status="away" />
                <x-store.avatar name="Ayşe Yılmaz" status="busy" />
                <x-store.avatar name="Ayşe Yılmaz" status="offline" />
                <span class="inline-flex" data-intentional-error><x-store.avatar name="Broken Picture" src="/missing-avatar.png" status="online" /></span>
            </div>
            <x-store.avatar-group :people="$people" />
            <x-store.avatar-group :people="$people" size="sm" :max="2" />
            <x-store.avatar-group :people="array_slice($people, 0, 2)" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-tree">
        <h3 id="sg-tree" class="heading-card">Tree View</h3>
        <p class="max-w-prose text-sm text-gray-700">Nested items for the category tree, three levels at most. One item is in the tab order; Up and Down walk, Right opens or goes in, Left closes or goes out, Home and End jump, a letter finds the next name, Enter follows a link. The selected item is told by weight and a bar, a closed branch by its arrow.</p>
        <div class="specimens max-w-md">
            <x-store.tree-view label="Categories" :items="$tree" selected="white" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-structured">
        <h3 id="sg-structured" class="heading-card">Structured List</h3>
        <p class="max-w-prose text-sm text-gray-700">Rows of related facts. With columns it is a table whose first cell names the row, and it can be selectable with one radio per row; without columns it is a list of terms and descriptions. A cell without a value shows empty.</p>
        <div class="specimens max-w-2xl">
            <x-store.structured-list caption="Fabrics" :columns="$columns" :rows="$rows" />
            <x-store.structured-list caption="Choose a fabric" :columns="$columns" :rows="$rows" selectable name="sg-fabric" selected="a" />
            <x-store.structured-list caption="Delivery and warranty" :rows="$facts" />
        </div>
    </section>
</div>
