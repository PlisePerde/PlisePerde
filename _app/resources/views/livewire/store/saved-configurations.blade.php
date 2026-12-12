{{-- The sizes and choices kept in this browser (W-11, S-09); nothing shows while the list is empty. Each one goes back into the cart as it was kept, is opened on its product page to be changed, or is forgotten. --}}
<section @class(['flex flex-col gap-3', $class]) aria-labelledby="saved-configurations-heading" x-data="savedConfigurations" x-show="entries.length" x-cloak data-saved-configurations>
    <h2 id="saved-configurations-heading" class="type-section-title">{{ __('saved.title') }}</h2>
    <p class="text-sm text-text-body">{{ __('saved.hint') }}</p>
    <ul role="list" class="flex flex-col gap-2" wire:ignore>
        <template x-for="entry in entries" :key="entry.url">
            <li class="flex flex-wrap items-center justify-between gap-3 border border-border p-3" data-saved-entry>
                <p class="type-body min-w-0 wrap-anywhere" x-text="label(entry)"></p>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                    <x-store.button variant="secondary" x-on:click="addToCart(entry)" x-bind:disabled="busy === entry.url" data-saved-add>{{ __('saved.add') }}<span class="sr-only" x-text="': ' + entry.name"></span></x-store.button>
                    <x-store.link href="#" :standalone="true" class="type-body text-text-strong underline" x-bind:href="entry.url" data-saved-edit>{{ __('saved.edit') }}<span class="sr-only" x-text="': ' + entry.name"></span></x-store.link>
                    <x-store.button variant="link" class="tap inline-flex min-w-11 items-center type-body text-text-strong underline" x-on:click="forget(entry.url)" data-saved-remove>{{ __('saved.remove') }}<span class="sr-only" x-text="': ' + entry.name"></span></x-store.button>
                </div>
            </li>
        </template>
    </ul>
</section>
