@props(['index', 'key', 'title', 'summary' => null, 'valid' => true, 'last' => false])

{{-- One step of the wizard (SHB-26): on a phone a full screen, from 768 px up an accordion section whose closed heading sums the step up. Without JavaScript every step is on the page. --}}
<section aria-labelledby="wizard-{{ $key }}" {{ $attributes->class('flex min-w-0 flex-col gap-action md:border-b md:border-border md:pb-card') }} data-wizard-step="{{ $index }}" x-show="desktop || step === {{ $index }}">
    <p class="type-eyebrow -mb-title-desc" aria-hidden="true" data-step-eyebrow>{{ __('ds2_forms.wizard.step_number', ['number' => $index + 1]) }}</p>
    <h2 id="wizard-{{ $key }}">
        <button type="button" class="tap flex w-full min-w-0 flex-wrap items-center justify-between gap-x-stack gap-y-title-desc-tight py-title-desc-tight text-start" aria-controls="panel-wizard-{{ $key }}" aria-expanded="true" x-bind:aria-expanded="(! desktop || step === {{ $index }}).toString()" x-on:click="go({{ $index }})">
            <span class="type-section-title min-w-0 max-w-full break-words">{{ $title }}</span>
            @if ($summary !== null)
                <span class="type-body min-w-0 break-words text-end" data-step-summary x-show="desktop && step !== {{ $index }}" x-cloak>{{ $summary }}</span>
            @endif
        </button>
    </h2>
    <div id="panel-wizard-{{ $key }}" class="flex min-w-0 flex-col gap-action" x-show="! desktop || step === {{ $index }}">
        {{ $slot }}
        @unless ($last)
            <x-store.button variant="secondary" class="hidden self-start md:inline-flex" data-step-next x-on:click="next()" :disabled="! $valid" x-bind:disabled="! valid()">{{ __('store.wizard.next') }}</x-store.button>
        @endunless
    </div>
</section>
