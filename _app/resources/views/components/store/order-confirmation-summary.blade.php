@props(['number', 'email' => null, 'nextSteps' => [], 'deliveryEstimate' => null, 'documents' => []])

{{-- The blocks of the "order received" screen as one presentational unit: the order number (copied with one tap, a step under the page title), the confirmation e-mail note, what the buyer has to do now (the action slot: state, transfer or card payment), what happens next, the delivery estimate (a delivery-estimate component or text) and links to the documents. --}}
<div {{ $attributes->class('flex min-w-0 flex-col gap-group') }} data-order-confirmation>
    <div class="flex min-w-0 flex-col gap-title-desc-tight border-b border-border pb-stack" data-order-identity>
        <p class="type-eyebrow">{{ __('shopping.order_confirmation.number') }}</p>
        <div class="flex min-w-0 flex-wrap items-center gap-x-action" x-data="copyText(@js($number))">
            <p class="type-section-title min-w-0 tabular-nums wrap-anywhere" data-order-number><bdi dir="ltr">{{ $number }}</bdi></p>
            <x-store.button variant="ghost" size="sm" class="shrink-0 gap-1.5" x-on:click="copy()" data-number-copy>
                <x-store.icon name="document-duplicate" size="sm" x-show="! copied" />
                <x-store.icon name="check" size="sm" x-show="copied" x-cloak />
                <span x-text="copied ? {{ \Illuminate\Support\Js::from(__('order_page.transfer.copied')) }} : {{ \Illuminate\Support\Js::from(__('order_page.transfer.copy')) }}">{{ __('order_page.transfer.copy') }}</span><span class="sr-only">: {{ __('shopping.order_confirmation.number') }}</span>
            </x-store.button>
        </div>
        <p class="type-body break-words wrap-anywhere text-text-muted" data-confirmation-email>{{ $email === null ? __('shopping.order_confirmation.email_pending') : __('shopping.order_confirmation.email_sent', ['email' => $email]) }}</p>
    </div>
    @isset($action)
        <div class="flex min-w-0 flex-col gap-stack" data-confirmation-action>{{ $action }}</div>
    @endisset
    @if ($nextSteps !== [])
        <section class="flex min-w-0 flex-col gap-title-desc border-t border-border pt-stack" aria-labelledby="order-next-heading">
            <h2 id="order-next-heading" class="type-section-title">{{ __('shopping.order_confirmation.next_heading') }}</h2>
            <ol class="type-body flex list-decimal flex-col gap-list-item ps-5" data-next-steps>
                @foreach ($nextSteps as $step)
                    <li class="break-words">{{ $step }}</li>
                @endforeach
            </ol>
        </section>
    @endif
    @if ($deliveryEstimate !== null)
        <section class="flex min-w-0 flex-col gap-title-desc border-t border-border pt-stack" aria-labelledby="order-delivery-heading" data-confirmation-delivery>
            <h2 id="order-delivery-heading" class="type-section-title">{{ __('shopping.order_confirmation.delivery') }}</h2>
            <p class="type-body break-words">{{ $deliveryEstimate }}</p>
        </section>
    @endif
    @if ($documents !== [])
        <section class="flex min-w-0 flex-col gap-title-desc border-t border-border pt-stack" aria-labelledby="order-documents-heading">
            <h2 id="order-documents-heading" class="type-section-title">{{ __('shopping.order_confirmation.documents') }}</h2>
            <ul role="list" class="flex flex-wrap gap-action" data-confirmation-documents>
                @foreach ($documents as $document)
                    <li class="max-sm:w-full"><x-store.button variant="secondary" class="max-sm:w-full" :href="$document['url']">{{ $document['label'] }}</x-store.button></li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
