<x-store.layout :title="$headline['title']" robots="noindex, nofollow" page-type="order">
    <x-store.analytics-event :event="$analyticsEvent" />
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header :clamp="false" :title="$headline['title']" :description="$headline['lead']" data-order-state="{{ $headline['key'] }}" />

    @php $summaryDocuments = $summary['documents']; @endphp
    @php $declined = $cardPaymentUrl && $cardDeclined; @endphp
    {{-- The buyer's own steps are listed only while a payment waits; once paid, the order timeline tells what comes next. --}}
    @php $nextSteps = match (true) { (bool) $transfer => __('ds2_checkout.next_steps.transfer'), (bool) $cardPaymentUrl => __('ds2_checkout.next_steps.card'), default => [] }; @endphp
    @php
        // A payment still awaited: pay now, another way, look again, or ask us.
        $pendingActions = $cardPaymentUrl === null ? [] : array_values(array_filter([
            ['label' => __('store.checkout.complete_payment'), 'href' => $cardPaymentUrl, 'variant' => 'primary'],
            $whatsappUrl === null ? null : ['label' => __('order_states.bank'), 'href' => $whatsappUrl, 'variant' => 'secondary'],
            ['label' => __('ds2_checkout.refresh_status'), 'href' => request()->fullUrl(), 'variant' => 'secondary'],
            ['label' => __('ds2_checkout.contact_us'), 'href' => app(\App\Services\Routing\StorePages::class)->url('contact'), 'variant' => 'link'],
        ]));
    @endphp
    <section class="container-page section-space">
        <div class="blueprint relative min-w-0 border border-border p-panel">
            <x-store.corner-marks />
            {{-- Three blocks in reading order: what happened and what to do, what was bought, then everything else. On a wide screen the
                 summary stands beside both other blocks; on a phone and a tablet the total comes before the account form. --}}
            <div class="grid min-w-0 grid-cols-1 gap-group lg:grid-cols-[minmax(0,1fr)_minmax(0,26rem)] lg:grid-rows-[auto_1fr] lg:gap-x-section" data-order-layout>
            <div class="flex min-w-0 flex-col gap-group lg:col-start-1 lg:row-start-1" data-order-main>
            <x-store.order-confirmation-summary :number="$order->order_number" :email="$confirmationEmail" :next-steps="(array) $nextSteps">
                <x-slot:action>
                    @include('store.order.state', ['state' => $state, 'showFailure' => ! $declined, 'showStatus' => $timelineSteps === [], 'showProduction' => $timelineSteps === []])
                    @if ($transfer)
                        @include('store.order.transfer')
                    @elseif ($cardPaymentUrl)
                        <div class="flex min-w-0 flex-col gap-stack" data-card-pending>
                            @if ($cardDeclined)
                                <x-store.payment-state-panel state="declined" :message="$state['failure']" :actions="$declinedActions">
                                    @if ($paymentDueAt)
                                        @include('store.order.countdown', ['deadline' => $paymentDueAt])
                                    @endif
                                </x-store.payment-state-panel>
                            @else
                                <x-store.payment-state-panel state="pending" :message="__('order_page.card.pending')" :actions="$pendingActions">
                                    <p class="type-body">{{ __('ds2_checkout.pending_order', ['number' => $order->order_number]) }}</p>
                                    @if ($paymentDueAt)
                                        @include('store.order.countdown', ['deadline' => $paymentDueAt])
                                    @endif
                                </x-store.payment-state-panel>
                            @endif
                        </div>
                    @endif
                </x-slot:action>
            </x-store.order-confirmation-summary>

            @if ($timelineSteps !== [] || $promisedOn !== null)
                <section class="flex min-w-0 flex-col gap-stack border-t border-border pt-stack" aria-labelledby="order-timeline-heading" data-order-progress>
                    <h2 id="order-timeline-heading" class="type-section-title break-words">{{ __('commerce.timeline.label') }}</h2>
                    @if ($timelineSteps !== [])
                        <x-store.order-timeline layout="stepper" :steps="$timelineSteps" :carrier="$timelineParcel['carrier'] ?? null" :tracking-number="$timelineParcel['number'] ?? null" :tracking-url="$timelineParcel['url'] ?? null" />
                    @endif
                    @if ($promisedOn !== null && ! in_array($order->status, [\App\Enums\OrderStatus::Delivered, \App\Enums\OrderStatus::Completed, \App\Enums\OrderStatus::Cancelled], true))
                        <x-store.delivery-estimate :earliest="$promisedOn" :live="false" data-confirmation-delivery />
                    @endif
                </section>
            @endif

            @if ($shipments !== [])
                <div class="flex min-w-0 flex-col gap-stack border-t border-border pt-stack" data-order-shipments>
                    <h2 class="type-section-title break-words">{{ __('store.order_page.shipments') }}</h2>
                    @if ($partiallyShipped)
                        <p><x-store.badge>{{ __('store.order_page.partially_shipped') }}</x-store.badge></p>
                    @endif
                    <ul role="list" class="type-body flex flex-col gap-stack">
                        @foreach ($shipments as $shipment)
                            <li class="flex min-w-0 flex-wrap items-center gap-x-4 gap-y-title-desc-tight break-words">
                                <span class="type-label">{{ $shipment['carrier'] }}</span>
                                <span>{{ $shipment['status'] }}</span>
                                @if ($shipment['number'])
                                    <bdi dir="ltr" class="type-data wrap-anywhere">{{ $shipment['number'] }}</bdi>
                                @endif
                                @if ($shipment['url'])
                                    <x-store.link :href="$shipment['url']" :standalone="true" class="underline">{{ __('store.order_page.track') }}</x-store.link>
                                @endif
                                @if ($shipment['updated'])
                                    <span class="type-caption">{{ __('order_page.last_movement', ['date' => $shipment['updated']]) }}</span>
                                @endif
                                @if ($shipment['items'] !== [])
                                    <div class="w-full min-w-0" data-shipment-items>
                                        <p class="type-eyebrow">{{ __('order_states.packages') }}</p>
                                        <ul role="list">
                                            @foreach ($shipment['items'] as $line)<li>{{ $line }}</li>@endforeach
                                        </ul>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (config()->boolean('store.order_page_requests'))
                {{-- Cancelling, returning and asking for service stay one line away on a phone and open on a wide screen. --}}
                @if ($cancelOffered || $order->status === \App\Enums\OrderStatus::Delivered)
                    <div x-data="summaryFold" class="min-w-0">
                        <details id="order-requests" class="min-w-0 border border-border">
                            <summary class="tap type-section-title flex min-w-0 cursor-pointer items-center break-words px-card">{{ __('ds2_checkout.requests_title') }}</summary>
                            <div class="flex min-w-0 flex-col gap-stack px-card pb-card">
                                @if ($cancelOffered)
                                    <livewire:store.order-cancel-panel :order-id="$order->id" />
                                @endif
                                <livewire:store.order-return-panel :order-id="$order->id" />
                                <livewire:store.order-service-panel :order-id="$order->id" />
                            </div>
                        </details>
                    </div>
                @else
                    <livewire:store.order-return-panel :order-id="$order->id" />
                    <livewire:store.order-service-panel :order-id="$order->id" />
                @endif
            @endif

            @if ($deliveredLinks !== [])
                <div class="flex min-w-0 flex-col gap-stack border-t border-border pt-stack" data-order-delivered>
                    <h2 class="type-section-title break-words">{{ __('store.order_page.delivered') }}</h2>
                    <p class="type-body">{{ __('order_page.after_sales') }}</p>
                    <ul role="list" class="flex flex-wrap gap-action">
                        @foreach ($deliveredLinks as $link)
                            <li class="max-sm:w-full"><x-store.button variant="secondary" class="max-sm:w-full" :href="$link['url']">{{ __('store.order_page.links.'.$link['key']) }}</x-store.button></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($reorderLinks !== [])
                <div class="flex min-w-0 flex-col gap-stack border-t border-border pt-stack" data-order-reorder>
                    <h2 class="type-section-title break-words">{{ $order->status === \App\Enums\OrderStatus::Cancelled ? __('store.order_page.cancelled') : __('order_page.reorder_title') }}</h2>
                    <ul role="list" class="flex flex-col gap-action">
                        @foreach ($reorderLinks as $link)
                            @if ($link['url'])
                                <li><x-store.button variant="primary" class="w-full sm:w-auto" :href="$link['url']">{{ __('store.order_page.reorder', ['name' => $link['name']]) }}</x-store.button></li>
                            @else
                                <li class="type-caption" data-reorder-unavailable>{{ __('order_page.reorder_unavailable', ['name' => $link['name']]) }}</li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            @endif

            </div>

            {{-- What was bought, the papers and the ways to reach the shop: beside the other blocks on a wide screen, right after the first one on a phone. --}}
            <aside class="flex min-w-0 flex-col gap-group lg:sticky lg:top-6 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:self-start lg:border-s lg:border-border lg:ps-section" aria-label="{{ __('order_page.summary.title') }}" data-order-aside>
            @include('store.order.summary', ['summary' => $summary, 'withdrawalExempt' => $withdrawalExempt, 'withdrawalLines' => $withdrawalLines])

            @if ($summaryDocuments || $order->status !== \App\Enums\OrderStatus::Cancelled)
                <section id="order-documents" class="flex min-w-0 scroll-mt-4 flex-col gap-title-desc border-t border-border pt-stack" aria-labelledby="order-documents-heading" data-order-papers>
                    <h2 id="order-documents-heading" class="type-section-title break-words">{{ __('returns.documents.title') }}</h2>
                    <div class="flex min-w-0 flex-col">
                        @if ($summaryDocuments)
                            <livewire:store.order-documents :order-id="$order->id" />
                        @endif
                        @if ($order->status !== \App\Enums\OrderStatus::Cancelled)
                            <livewire:store.order-documents-panel :order-id="$order->id" />
                        @endif
                    </div>
                </section>
            @endif
            </aside>

            <div class="flex min-w-0 flex-col gap-group lg:col-start-1 lg:row-start-2" data-order-more>
            @if ($order->user_id === null && ! \Illuminate\Support\Facades\Auth::check())
                <livewire:store.create-account-offer :order-id="$order->id" />
            @endif

            <x-store.offer-list :offers="$offers" placement="thank_you" />

            <div>
                <x-store.button variant="secondary" class="w-full sm:w-auto" :href="app(\App\Services\Routing\ContentUrl::class)->home()">{{ __('store.order_thanks.back') }}</x-store.button>
            </div>
            </div>
            </div>
        </div>
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
