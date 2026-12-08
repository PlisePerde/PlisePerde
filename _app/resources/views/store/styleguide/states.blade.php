@php
    $types = ['a' => 'Venetian', 'b' => 'Pleated'];
    $variants = ['empty', 'no-results', 'error', 'offline', 'maintenance', 'forbidden', 'session-expired', 'not-found', 'partial-failure', 'rate-limited'];
    $livewireLazy = "use Livewire\\Attributes\\Lazy;\n\n#[Lazy]\nfinal class ProductReviews extends Component\n{\n    public function placeholder(): View\n    {\n        return view('livewire.placeholders.reviews');\n    }\n}\n\n{{-- livewire/placeholders/reviews.blade.php --}}\n<x-store.async-region state=\"loading\" label=\"Reviews are loading\" />";
    $livewireInit = "public string \$state = 'loading';\n\npublic function load(): void\n{\n    try {\n        \$this->reviews = \$this->loader->forProduct(\$this->product);\n        \$this->state = 'ready';\n    } catch (Throwable \$e) {\n        report(\$e);\n        \$this->state = 'error';\n    }\n}\n\n{{-- view --}}\n<x-store.async-region :state=\"\$state\" init-action=\"load\" retry-action=\"load\">\n    ...the reviews...\n</x-store.async-region>";
@endphp

    <section class="flex flex-col gap-6" data-styleguide-state-panel>
        <h3 class="heading-card">State panel</h3>
        <p class="max-w-3xl text-sm text-text-body">One panel for every empty, failed or unavailable state of a region or a page: an icon, a title, a message and up to two actions. Failures that appear after the page loaded use role alert; lasting states such as not found are plain content; the title level is set with level (1 on a real page that holds nothing else).</p>
        <div class="specimens">
            @foreach ($variants as $variant)
                <div class="flex flex-col gap-2">
                    <span class="mono-label">{{ $variant }}</span>
                    <x-store.state-panel :variant="$variant" />
                </div>
            @endforeach
        </div>
    </section>

    <section class="flex flex-col gap-6" data-styleguide-state-panel-sizes>
        <h3 class="heading-card">State panel sizes, actions and loading</h3>
        <p class="max-w-3xl text-sm text-text-body">Inline fits a column or a card, section fills a region and page replaces the whole content (level 1 on a real page; the samples stay below the page heading). The retry button shows a spinner and aria-busy while it works, and the panel keeps its place.</p>
        <div class="specimens max-w-3xl">
            <x-store.state-panel variant="error" size="inline" :retry="true" retry-action="reload" />
            <x-store.state-panel variant="partial-failure" size="inline" :retry="true" :retrying="true" />
            <x-store.state-panel variant="no-results" size="section">
                <x-slot:primary><x-store.button href="#main">Clear all filters</x-store.button></x-slot:primary>
                <x-slot:secondary><x-store.button href="#main" variant="secondary">Browse all blinds</x-store.button></x-slot:secondary>
            </x-store.state-panel>
            <x-store.state-panel variant="offline" size="section" :retry="true" />
            <x-store.state-panel variant="rate-limited" size="section" title="Too many attempts to sign in with the same address, so this form is locked for fifteen minutes to keep your account safe" message="You can reset your password instead, or wait and try again." />
            <x-store.state-panel variant="not-found" size="page" :level="3">
                <x-slot:primary><x-store.button href="#main">Go to the home page</x-store.button></x-slot:primary>
            </x-store.state-panel>
            <div class="max-w-xs">
                <span class="mono-label">Mobile width</span>
                <x-store.state-panel variant="session-expired" size="inline">
                    <x-slot:primary><x-store.button href="#main" size="sm">Sign in</x-store.button></x-slot:primary>
                </x-store.state-panel>
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-6" data-styleguide-image-fallback>
        <h3 class="heading-card">Image fallback</h3>
        <p class="max-w-3xl text-sm text-text-body">A picture that cannot load is swapped for a placeholder with an icon, the alternative text and a reload button. Left: a picture that fails live, with a retry. Middle: the placeholder pinned. Right: a long alternative text. responsive-image takes the same behaviour with the opt-in prop fallback.</p>
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
            <x-store.image-fallback alt="White pleated blind in a living room" data-intentional-error><img src="/_styleguide/missing-image.webp" alt="White pleated blind in a living room" width="400" height="300" class="aspect-4/3 w-full object-cover"></x-store.image-fallback>
            <x-store.image-fallback alt="White pleated blind in a living room" :broken="true" />
            <x-store.image-fallback alt="A very long alternative text that describes a pleated blind in a bright living room with a wide window and a sofa" :broken="true" :retry="false" ratio="aspect-square" />
        </div>
    </section>

    <section class="flex flex-col gap-6" data-styleguide-retry-block>
        <h3 class="heading-card">Retry block</h3>
        <p class="max-w-3xl text-sm text-text-body">The failure of one part of a page, such as the reviews or the related products: the rest of the page stays usable. Use wire:click through retry-action, or retry-attributes for Alpine.</p>
        <div class="specimens max-w-3xl">
            <x-store.retry-block retry-action="loadReviews" />
            <x-store.retry-block message="The related products could not be loaded." retry-action="loadRelated" report-url="#main" />
            <x-store.retry-block :retrying="true" report-url="#main" />
            <x-store.retry-block message="Reviews for this product could not be loaded because the connection was interrupted while the list was loading, so none of the stars or comments can be shown right now." retry-action="loadReviews" report-url="#main" />
            <div class="max-w-xs"><x-store.retry-block retry-action="loadReviews" report-url="#main" /></div>
        </div>
    </section>

    <section class="flex flex-col gap-6" data-styleguide-async-region>
        <h3 class="heading-card">Async region</h3>
        <p class="max-w-3xl text-sm text-text-body">A part that loads after the page: placeholder, content, failure. The state belongs to the server (a Livewire property), so the same markup serves the first paint, the result and the retry. The placeholder keeps the size of the content to avoid layout shift, and the region is a polite live region.</p>
        <div class="specimens max-w-3xl">
            <x-store.async-region state="loading" label="Reviews are loading" />
            <x-store.async-region state="loading" label="Products are loading">
                <x-slot:placeholder><div class="grid grid-cols-2 gap-4" aria-hidden="true"><x-store.skeleton variant="product-card" /><x-store.skeleton variant="product-card" /></div></x-slot:placeholder>
            </x-store.async-region>
            <x-store.async-region state="ready"><p class="text-sm text-text-body">Customers rate this blind 4.8 out of 5 in 126 reviews.</p></x-store.async-region>
            <x-store.async-region state="error" retry-action="load" report-url="#main" />
            <x-store.async-region state="error" :retrying="true" retry-action="load" />
        </div>
        <div class="flex flex-col gap-2">
            <h4 class="mono-label text-text-strong">Livewire lazy placeholder</h4>
            <pre class="sg-code"><code>{{ $livewireLazy }}</code></pre>
            <h4 class="mono-label text-text-strong">wire:init with a failure</h4>
            <pre class="sg-code"><code>{{ $livewireInit }}</code></pre>
        </div>
    </section>

    <section class="flex flex-col gap-6" data-styleguide-checkbox-states>
        <h3 class="heading-card">Indeterminate, select all and read-only</h3>
        <p class="max-w-3xl text-sm text-text-body">A parent checkbox with child checkboxes: the parent is checked when all children are, mixed when some are, and clears or fills them when pressed. It is wired with x-data="storeSelectAll", select-all on the parent and select-child on the children. Read-only fields keep their value, stay focusable and are submitted, unlike disabled ones.</p>
        <div class="grid grid-cols-1 gap-8 md:grid-cols-2">
            <div x-data="storeSelectAll" class="flex flex-col gap-1" role="group" aria-labelledby="sg-select-all">
                <x-store.checkbox name="sg-all" label="All colours" value="all" :select-all="true" />
                <div class="flex flex-col gap-1 ps-8">
                    <x-store.checkbox name="sg-colour" label="White" value="white" :select-child="true" :checked="true" />
                    <x-store.checkbox name="sg-colour" label="Cream" value="cream" :select-child="true" />
                    <x-store.checkbox name="sg-colour" label="Grey" value="grey" :select-child="true" />
                </div>
                <p id="sg-select-all" class="sr-only">Colour selection</p>
            </div>
            <div class="flex flex-col gap-3">
                <x-store.checkbox name="sg-mixed" label="Mixed state set from the server" value="1" :indeterminate="true" />
                <label class="text-sm font-medium" for="sg-ro-input">Read-only input</label>
                <x-store.input name="sg-ro-input" value="120 cm" readonly />
                <label class="text-sm font-medium" for="sg-ro-select">Read-only select</label>
                <x-store.select name="sg-ro-select" :options="$types" selected="b" :readonly="true" />
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-6" data-styleguide-gov-patterns>
        <h3 class="heading-card">Interruption and problem pages</h3>
        <p class="max-w-3xl text-sm text-text-body">Two page patterns after the GOV.UK design system: a service unavailable page that says what happened and when to come back, and an interruption page that stops the visitor before something that cannot be undone and offers a way on.</p>
        <div class="specimens max-w-3xl">
            <x-store.state-panel variant="maintenance" size="section" :level="3" title="Sorry, the service is unavailable" message="You will be able to use the shop again from 09:00 tomorrow.">
                <p>Your cart is saved. Nothing you have chosen will be lost.</p>
                <x-slot:secondary><x-store.button href="#main" variant="secondary">Contact us</x-store.button></x-slot:secondary>
            </x-store.state-panel>
            <x-store.state-panel variant="error" size="section" :level="3" title="There is a problem" message="Your order could not be placed and you have not been charged.">
                <p>Try again in a few minutes. If it keeps happening, contact us and quote the time of your attempt.</p>
                <x-slot:secondary><x-store.button href="#main" variant="secondary">Contact us</x-store.button></x-slot:secondary>
            </x-store.state-panel>
            <x-store.state-panel variant="session-expired" icon="exclamation-triangle" tone="warning" size="section" :level="3" title="You are about to leave the checkout" message="Your measurements are saved in this cart, but the delivery details you entered are not.">
                <x-slot:primary><x-store.button href="#main">Continue to the shop</x-store.button></x-slot:primary>
                <x-slot:secondary><x-store.button href="#main" variant="ghost">Stay in the checkout</x-store.button></x-slot:secondary>
            </x-store.state-panel>
        </div>
    </section>

@include('store.styleguide.states.matrix')
