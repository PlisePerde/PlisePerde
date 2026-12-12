{{-- How many cards stand in a row (ADR-0761): one grid mark that opens the list of choices. Which numbers a screen offers is decided in store/ds2-pages.css, so a phone never offers five: below the tablet width the row is fixed at two cards and the picker is not drawn. --}}
<div class="relative max-md:hidden" x-data="{ open: false }" x-on:keydown.escape="open = false" x-on:click.outside="open = false" data-column-picker>
    <x-store.icon-button variant="outline" :label="__('listing.columns_label')" aria-haspopup="true" x-bind:aria-expanded="open" x-on:click="open = ! open">
        <svg aria-hidden="true" focusable="false" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3.5" y="3.5" width="7" height="7"/><rect x="13.5" y="3.5" width="7" height="7"/><rect x="3.5" y="13.5" width="7" height="7"/><rect x="13.5" y="13.5" width="7" height="7"/></svg>
    </x-store.icon-button>
    <ul role="list" x-cloak x-show="open" class="absolute inset-e-0 top-full z-20 mt-1 flex w-max flex-col border border-border-strong bg-surface">
        @foreach (range(config()->integer('listing.columns.min'), config()->integer('listing.columns.max')) as $number)
            <li class="column-choice" data-columns-choice="{{ $number }}">
                <x-store.button variant="ghost" class="w-full justify-start text-start aria-pressed:bg-surface-inverse aria-pressed:text-text-inverse aria-pressed:hover:bg-surface-inverse" aria-pressed="false" x-bind:aria-pressed="showsColumns({{ $number }})" x-on:click="pickColumns({{ $number }}); open = false">{{ trans_choice('listing.columns_choice', $number, ['count' => $number]) }}</x-store.button>
            </li>
        @endforeach
    </ul>
</div>
