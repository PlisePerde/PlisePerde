@props(['index', 'key', 'title', 'summary' => null, 'valid' => true, 'last' => false, 'bare' => false])

{{-- One step of the wizard (SHB-26): on a phone a full screen, from 768 px up an accordion section whose closed heading sums the step up. Without JavaScript every step is on the page. --}}
<section @if ($bare) aria-label="{{ $title }}" @else aria-labelledby="wizard-{{ $key }}" @endif {{ $attributes->class('flex min-w-0 flex-col gap-action md:border-b md:border-border md:pb-card') }} data-wizard-step="{{ $index }}" @if ($bare) data-step-bare @endif x-show="desktop || step === {{ $index }}">
    @unless ($bare)
    <h2 id="wizard-{{ $key }}">
        <button type="button" class="tap flex w-full min-w-0 flex-wrap items-center justify-between gap-x-stack gap-y-title-desc-tight py-title-desc-tight text-start" aria-controls="panel-wizard-{{ $key }}" aria-expanded="true" x-bind:aria-expanded="(! desktop || step === {{ $index }}).toString()" x-on:click="go({{ $index }})">
            <span class="type-section-title min-w-0 max-w-full break-words">{{ $title }}</span>
            @if ($summary !== null)
                <span class="type-body min-w-0 break-words text-end" data-step-summary x-show="desktop && step !== {{ $index }}" x-cloak>{{ $summary }}</span>
            @endif
        </button>
    </h2>
    @endunless
    <div id="panel-wizard-{{ $key }}" class="flex min-w-0 flex-col gap-action" x-show="{{ $bare ? 'desktop ||' : '! desktop ||' }} step === {{ $index }}">
        {{ $slot }}
        {{-- The step's own way back and on, the same on every width: Back from the second step, Next until the last. Next is never blocked (like the bar on a phone): a step that is not complete takes the shopper to the field that is missing. --}}
        @if ($index > 0 || ! $last || isset($nav))
            <div class="flex min-w-0 flex-wrap items-center gap-action" data-step-nav>
                @if ($index > 0)
                    <x-store.button variant="secondary" data-step-back x-on:click="back()">{{ __('store.wizard.back') }}</x-store.button>
                @endif
                {{ $nav ?? '' }}
                @unless ($last || $bare)
                    <x-store.button variant="secondary" data-step-next x-on:click="next()" x-bind:aria-disabled="(! valid()).toString()" :aria-disabled="$valid ? 'false' : 'true'">{{ __('store.wizard.next') }}</x-store.button>
                @endunless
            </div>
        @endif
    </div>
</section>
