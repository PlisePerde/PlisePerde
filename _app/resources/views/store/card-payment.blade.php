<x-store.layout :title="__('store.card.title')" robots="noindex, nofollow" page-type="order">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header :clamp="false" :title="__('store.card.title')" :description="__('page_header.descriptions.card_payment')" />

    <section class="container-page section-space">
        {{-- On a phone the provider's form stands edge to edge without a box of ours around it. --}}
        <div class="relative flex min-w-0 flex-col gap-stack md:blueprint md:border md:border-border md:p-panel">
            <x-store.corner-marks class="max-md:hidden" />
            <p class="type-data break-words wrap-anywhere"><bdi dir="ltr">{{ $order->order_number }}</bdi></p>

            @if ($session === null)
                @php
                    $recovery = [
                        ['label' => __('order_states.retry'), 'href' => request()->fullUrl(), 'variant' => 'primary'],
                        ['label' => __('store.card.back'), 'href' => $orderUrl, 'variant' => 'secondary'],
                        ['label' => __('ds2_checkout.contact_us'), 'href' => app(\App\Services\Routing\StorePages::class)->url('contact'), 'variant' => 'link'],
                    ];
                @endphp
                <x-store.payment-state-panel state="unavailable" :message="__('store.card.unavailable')" :actions="$recovery" />
            @else
                <p class="type-body">{{ __('store.card.intro') }}</p>
                @if ($order->payment_due_at !== null && $order->payment_due_at->isFuture())
                    @include('store.order.countdown', ['deadline' => $order->payment_due_at->toIso8601String()])
                @endif
                <iframe src="{{ $session->url }}" title="{{ __('store.card.title') }}" class="payment-frame -mx-gutter border-y border-border md:mx-0 md:border" referrerpolicy="origin" allow="payment"></iframe>
                <x-store.return-guard-notice :return-url="$orderUrl" :return-label="__('store.card.back')" />
            @endif
        </div>
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
