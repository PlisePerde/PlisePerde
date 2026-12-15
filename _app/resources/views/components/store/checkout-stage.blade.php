@props(['number', 'title', 'open' => false, 'done' => false, 'summary' => [], 'continueLabel' => null])

@php
    $state = ! $open ? 'locked' : ($done ? 'done' : 'current');
    $lines = array_values(array_filter((array) $summary, static fn (mixed $line): bool => filled($line)));
    // The heading is the legend of the group, so assistive technology hears the stage's name once.
    $heading = new \Illuminate\Support\HtmlString('<h2 id="checkout-stage-'.(int) $number.'" tabindex="-1" class="flex min-w-0 flex-wrap items-baseline gap-x-action border-b border-border pb-title-desc"><span class="type-eyebrow border border-border bg-surface-muted px-2 py-1" data-stage-counter>'.(int) $number.'/'.\App\Livewire\Store\CheckoutPage::STAGES.'</span><span class="type-section-title min-w-0 break-words">'.e($title).'</span></h2>');
@endphp

{{-- One of the five stages of the payment page (SPT-17). Every stage is on the page in order. A locked stage shows its heading only, a finished one folds into what was chosen with a way to change it, and the current one shows its fields and the way to the next. The fields of a locked stage can neither be used nor sent. --}}
<section aria-labelledby="checkout-stage-{{ $number }}" data-checkout-stage="{{ $number }}" data-open="{{ $open ? 'true' : 'false' }}" data-state="{{ $state }}" class="min-w-0">
    <x-store.fieldset :legend="$heading" legend-class="block w-full min-w-0" gap="gap-0" :disabled="! $open" :aria-describedby="$open ? null : 'checkout-stage-'.$number.'-locked'">
        @if ($state === 'locked')
            <p id="checkout-stage-{{ $number }}-locked" class="type-caption flex items-start gap-2 pt-title-desc">
                <x-store.icon name="lock-closed" size="sm" />
                <span class="min-w-0">{{ __('checkout_flow.stage_locked') }}</span>
            </p>
        @elseif ($state === 'done')
            <div class="flex min-w-0 flex-wrap items-start justify-between gap-x-4" data-stage-summary>
                <div class="type-body flex min-w-0 flex-1 basis-40 flex-col py-action">
                    @foreach ($lines as $line)
                        <p class="min-w-0 break-words">{{ $line }}</p>
                    @endforeach
                </div>
                <x-store.button variant="link" wire:click="editStage({{ (int) $number }})" data-stage-edit>{{ __('ds2_checkout.stage_edit') }}<span class="sr-only">: {{ $title }}</span></x-store.button>
            </div>
        @endif
        <div @class(['min-w-0 flex-col gap-stack pt-stack', 'flex' => $state === 'current', 'hidden' => $state !== 'current']) data-stage-fields>
            {{ $slot }}
            @if ($state === 'current' && $continueLabel !== null)
                <x-store.button type="button" variant="primary" class="w-full" wire:click="completeStage({{ (int) $number }})" data-focus-errors data-stage-continue>{{ $continueLabel }}</x-store.button>
            @endif
        </div>
    </x-store.fieldset>
</section>
