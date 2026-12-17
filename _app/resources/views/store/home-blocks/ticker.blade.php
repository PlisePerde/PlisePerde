@php
    // Each half of the track must be wider than a wide screen, so a short list is repeated until it holds eight items.
    $copies = (int) max(1, ceil(8 / count($block['items'])));
@endphp

{{-- The running trust strip (spec 070, ADR-0762). The second half only continues the movement; assistive technology reads the list once, and search snippets skip the copies.
     No button is drawn: the whole strip is one, so a touch, a click or the keyboard stops it and starts it again (WCAG 2.2.2). --}}
<section class="trust-ticker full-bleed blueprint" aria-label="{{ __('store.home.ticker_label') }}" x-data="{ paused: false }" x-bind:data-paused="paused ? 'true' : null" data-ticker>
    <div class="trust-ticker-track">
        @foreach ([0, 1] as $half)
            <ul role="list" class="trust-ticker-group" @if ($half === 1) aria-hidden="true" @endif>
                @foreach (range(1, $copies) as $copy)
                    @foreach ($block['items'] as $item)
                        <li @class(['trust-ticker-item', 'trust-ticker-repeat' => $copy > 1]) @if ($copy > 1 && $half === 0) aria-hidden="true" @endif>
                            <span class="trust-ticker-icon"><x-store.icon :name="$item['icon']" /></span>
                            <span class="flex flex-col" @if ($copy > 1 || $half === 1) data-nosnippet @endif>
                                <span class="type-label text-text-strong">{{ $item['title'] }}</span>
                                <span class="type-caption">{{ $item['text'] }}</span>
                            </span>
                        </li>
                    @endforeach
                @endforeach
            </ul>
        @endforeach
    </div>
    <x-store.icon-button variant="cover" :label="__('store.home.ticker_pause')" aria-pressed="false" x-bind:aria-pressed="paused" x-on:click="paused = ! paused" data-ticker-switch />
</section>
