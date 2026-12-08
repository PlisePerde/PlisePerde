@props(['number', 'email' => null, 'nextSteps' => [], 'deliveryEstimate' => null, 'documents' => []])

{{-- The blocks of the "order received" screen as one presentational unit: the order number, the confirmation e-mail note, what the buyer has to do now (the action slot: state, transfer or card payment), what happens next, the delivery estimate (a delivery-estimate component or text) and links to the documents. --}}
<div {{ $attributes->class('flex min-w-0 flex-col gap-group') }} data-order-confirmation>
    <div class="flex min-w-0 flex-col gap-title-desc-tight">
        <p class="type-eyebrow">{{ __('shopping.order_confirmation.number') }}</p>
        <p class="type-section-title break-words wrap-anywhere" data-order-number><bdi dir="ltr">{{ $number }}</bdi></p>
        <p class="type-body break-words wrap-anywhere" data-confirmation-email>{{ $email === null ? __('shopping.order_confirmation.email_pending') : __('shopping.order_confirmation.email_sent', ['email' => $email]) }}</p>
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
