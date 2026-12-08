{{-- The sizes and choices kept in this browser (W-11, S-09); nothing shows while the list is empty. --}}
@if (app(\App\Settings\CartSettings::class)->saved_list_enabled)
    <section {{ $attributes->class('flex flex-col gap-3') }} aria-labelledby="saved-configurations-heading" x-data="savedConfigurations" x-show="entries.length" x-cloak data-saved-configurations>
        <h2 id="saved-configurations-heading" class="type-section-title">{{ __('saved.title') }}</h2>
        <p class="text-sm text-text-body">{{ __('saved.hint') }}</p>
        <ul role="list" class="flex flex-col gap-2">
            <template x-for="entry in entries" :key="entry.url">
                <li class="flex flex-wrap items-center justify-between gap-3 border border-border p-3">
                    <x-store.link href="#" x-bind:href="entry.url" class="tap inline-flex min-h-11 items-center underline"><span x-text="entry.name"></span></x-store.link>
                    <button type="button" class="tap inline-flex min-h-11 items-center justify-center border border-border-strong px-3 text-sm" x-on:click="forget(entry.url)">{{ __('saved.remove') }}<span class="sr-only" x-text="': ' + entry.name"></span></button>
                </li>
            </template>
        </ul>
    </section>
@endif
