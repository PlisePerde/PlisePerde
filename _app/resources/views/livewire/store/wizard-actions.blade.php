{{-- The last step's actions of a made-to-measure product, beside "add a size": add to the cart, keep or mail the configuration. --}}
@if ($this->unavailable)
    <x-store.stock-alert-form id="notify" action="notifyWhenBack" model="notifyEmail" :sent="$notifySent" />
@else
    @php($missing = $canAdd ? [] : $this->missingParts())
    {{-- Two equal columns: one more size and the cart button. While something is missing the cart button says what: on hover, on focus and on a tap. --}}
    <div class="grid basis-full grid-cols-2 items-stretch gap-action">
        @if ($madeToMeasure && ! $this->isEditing())
            <x-store.button variant="secondary" class="w-full" wire:click="addMeasure" :aria-disabled="$this->currentMeasureHasInput() && $this->missingParts() === [] ? null : 'true'" data-add-measure><x-store.icon name="plus" size="sm" />{{ __('wizard.add_measure') }}</x-store.button>
        @endif
        <x-store.tooltip id="tip-add-missing" class="w-full" :text="$missing === [] ? null : __('wizard.missing_tooltip', ['items' => implode(', ', array_column($missing, 'label'))])">
            <x-store.button variant="primary" class="w-full" wire:click="addToCart" data-wizard-add data-add-to-cart data-focus-errors wire:loading.attr="aria-busy" wire:target="addToCart" :aria-disabled="$canAdd ? null : 'true'" :aria-describedby="$missing !== [] ? 'tip-add-missing' : ($this->inStock === false ? 'add-blocked-reason' : null)">{{ $this->isEditing() ? __('wizard.update_line') : __('store.cart.add') }}</x-store.button>
        </x-store.tooltip>
    </div>
    @php($contact = app(\App\Settings\ContactSettings::class))
    @if (app(\App\Services\Messaging\WhatsAppChatLink::class)->canOpen($contact->whatsapp_e164))
        {{-- Help with a size or an option, one tap from the buttons: the shop's own WhatsApp number from the contact settings, with the product named in the message. --}}
        <div class="flex min-w-0 basis-full flex-col gap-title-desc border border-border p-card" data-wizard-support>
            <p class="type-card-title break-words">{{ __('wizard.support_title') }}</p>
            <p class="type-body break-words">{{ __('wizard.support_text') }}</p>
            <x-store.button variant="secondary" class="w-full" :href="app(\App\Services\Messaging\WhatsAppChatLink::class)->to($contact->whatsapp_e164, __('wizard.support_message', ['name' => $product->translatedOrDefault('name', $locale) ?? '', 'url' => ($productSlug = app(\App\Services\Routing\SlugRegistry::class)->slugOf($product, $locale)) === null ? '' : app(\App\Services\Routing\ContentUrl::class)->absolute($productSlug, $locale)]))" target="_blank" rel="noopener" data-wizard-support-link><x-store.social-icon network="whatsapp" size="size-4" />{{ __('wizard.support_button') }}</x-store.button>
        </div>
    @endif
@endif
@if ($this->sampleOffered)
    <x-store.button variant="secondary" wire:click="requestSample">{{ __('product_extras.sample_request') }}</x-store.button>
@endif
@if ($breakdown || ($widthMm !== null && $heightMm !== null))
    <x-store.keep-configuration :name="trim(($product->translated('name', $locale) ?? '').' · '.$this->sizeSummary(), ' ·')" />
@endif
@if (! $this->unavailable && $this->inStock === false)
    <p id="add-blocked-reason" class="type-caption basis-full">{{ __('store.checkout.out_of_stock') }}</p>
@endif
@if ($this->sampleOffered)
    <x-store.sample-dispatch class="basis-full" />
@endif
@if ($this->unavailable || $this->inStock === false)
    <x-store.link href="#similar-heading" standalone class="type-body w-fit underline" x-show="hasSimilar" x-cloak data-similar-alternatives>{{ __('storefront_states.similar_alternatives') }}</x-store.link>
@endif
