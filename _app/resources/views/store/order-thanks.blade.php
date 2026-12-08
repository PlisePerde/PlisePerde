<x-store.layout :title="$headline['title']" robots="noindex, nofollow" page-type="order">
    <x-store.analytics-event :event="$analyticsEvent" />
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header type="order" :title="$headline['title']" :description="$headline['lead']" :meta="[$order->placed_at?->copy()->timezone(app(\App\Settings\GeneralSettings::class)->timezone)->locale(app()->getLocale())->isoFormat('LL')]" :step="$headline['key'] === 'received' ? 3 : null" data-order-state="{{ $headline['key'] }}" />

    @php $summaryDocuments = $summary['documents']; @endphp
    @php $declined = $cardPaymentUrl && $cardDeclined; @endphp
    @php $paid = ! in_array($order->status, [\App\Enums\OrderStatus::Cancelled, \App\Enums\OrderStatus::PendingPayment], true); @endphp
    @php $nextSteps = match (true) { (bool) $transfer => __('ds2_checkout.next_steps.transfer'), (bool) $cardPaymentUrl => __('ds2_checkout.next_steps.card'), in_array($order->status, [\App\Enums\OrderStatus::Placed, \App\Enums\OrderStatus::InProduction, \App\Enums\OrderStatus::QualityCheck, \App\Enums\OrderStatus::Packed], true) => __('ds2_checkout.next_steps.paid'), default => [] }; @endphp
    @php
        $documentLinks = $summaryDocuments ? [['label' => __('ds2_checkout.documents_jump'), 'url' => '#order-documents']] : [];
        // A payment still awaited: pay now, another way, look again, or ask us.
        $pendingActions = $cardPaymentUrl === null ? [] : array_values(array_filter([
            ['label' => __('store.checkout.complete_payment'), 'href' => $cardPaymentUrl, 'variant' => 'primary'],
            $whatsappUrl === null ? null : ['label' => __('order_states.bank'), 'href' => $whatsappUrl, 'variant' => 'secondary'],
            ['label' => __('ds2_checkout.refresh_status'), 'href' => request()->fullUrl(), 'variant' => 'secondary'],
            ['label' => __('ds2_checkout.contact_us'), 'href' => app(\App\Services\Routing\StorePages::class)->url('contact'), 'variant' => 'link'],
        ]));
    @endphp
    <section class="container-page section-space">
        <div class="blueprint relative flex min-w-0 max-w-4xl flex-col gap-group border border-border p-panel">
            <x-store.corner-marks />
            <x-store.order-confirmation-summary :number="$order->order_number" :email="$confirmationEmail" :next-steps="(array) $nextSteps" :delivery-estimate="$promised"
                :documents="$documentLinks">
                <x-slot:action>
                    @include('store.order.state', ['state' => $state, 'showFailure' => ! $declined])
                    @if ($transfer)
                        @php $iban = preg_replace('/\s+/', '', (string) $transfer->iban_snapshot); @endphp
                        @php $decimals = $order->currency_exponent; @endphp
                        @php $amount = $decimals > 0 ? intdiv($order->total_minor, 10 ** $decimals).(new \NumberFormatter(app()->getLocale(), \NumberFormatter::DECIMAL))->getSymbol(\NumberFormatter::DECIMAL_SEPARATOR_SYMBOL).str_pad((string) ($order->total_minor % (10 ** $decimals)), $decimals, '0', STR_PAD_LEFT) : (string) $order->total_minor; @endphp
                        <div class="flex min-w-0 flex-col gap-stack border-t border-border pt-stack">
                            <h2 class="type-section-title break-words">{{ __('store.order_thanks.next') }}</h2>
                            <p class="type-body">{{ trans_choice('store.order_thanks.transfer_intro', (int) $hours, ['hours' => $hours]) }}</p>
                            @include('store.order.countdown', ['deadline' => $deadlineAt])
                            <dl class="grid grid-cols-1 gap-stack sm:grid-cols-2">
                                <div class="min-w-0"><dt class="type-eyebrow">{{ __('store.order_thanks.bank') }}</dt><dd class="type-body break-words">{{ $transfer->bank_name_snapshot }}</dd></div>
                                <div class="min-w-0"><dt class="type-eyebrow">{{ __('store.order_thanks.holder') }}</dt><dd class="type-body break-words">{{ $transfer->account_holder_snapshot }}</dd></div>
                                <div class="min-w-0 sm:col-span-2" data-transfer-iban x-data="copyText(@js($iban))">
                                    <dt class="type-eyebrow">{{ __('store.order_thanks.iban') }}</dt>
                                    <dd class="flex min-w-0 flex-wrap items-center gap-action">
                                        <bdi dir="ltr" class="type-price min-w-0 tabular-nums break-all">{{ trim(chunk_split((string) $iban, 4, ' ')) }}</bdi>
                                        <x-store.button variant="secondary" size="sm" x-on:click="copy()"><span x-text="copied ? {{ \Illuminate\Support\Js::from(__('order_page.transfer.copied')) }} : {{ \Illuminate\Support\Js::from(__('order_page.transfer.copy')) }}">{{ __('order_page.transfer.copy') }}</span><span class="sr-only">: {{ __('store.order_thanks.iban') }}</span></x-store.button>
                                    </dd>
                                </div>
                                <div class="min-w-0" data-transfer-amount x-data="copyText(@js($amount))">
                                    <dt class="type-eyebrow">{{ __('order_page.transfer.amount') }}</dt>
                                    <dd class="flex min-w-0 flex-wrap items-center gap-action">
                                        <span class="type-price-lg break-words">{{ $total }}</span>
                                        <x-store.button variant="secondary" size="sm" x-on:click="copy()"><span x-text="copied ? {{ \Illuminate\Support\Js::from(__('order_page.transfer.copied')) }} : {{ \Illuminate\Support\Js::from(__('order_page.transfer.copy')) }}">{{ __('order_page.transfer.copy') }}</span><span class="sr-only">: {{ __('order_page.transfer.amount') }}</span></x-store.button>
                                    </dd>
                                </div>
                                <div class="min-w-0" data-transfer-reference x-data="copyText(@js($order->order_number))">
                                    <dt class="type-eyebrow">{{ __('order_page.transfer.reference') }}</dt>
                                    <dd class="flex min-w-0 flex-wrap items-center gap-action">
                                        <bdi dir="ltr" class="type-price tabular-nums wrap-anywhere">{{ $order->order_number }}</bdi>
                                        <x-store.button variant="secondary" size="sm" x-on:click="copy()"><span x-text="copied ? {{ \Illuminate\Support\Js::from(__('order_page.transfer.copied')) }} : {{ \Illuminate\Support\Js::from(__('order_page.transfer.copy')) }}">{{ __('order_page.transfer.copy') }}</span><span class="sr-only">: {{ __('order_page.transfer.reference') }}</span></x-store.button>
                                    </dd>
                                </div>
                                <div class="min-w-0 sm:col-span-2"><dt class="type-eyebrow">{{ __('store.order_thanks.deadline') }}</dt><dd class="type-body break-words">{{ $deadline }}</dd></div>
                            </dl>
                            @if ($receiptWhatsApp)
                                <p><x-store.link :href="$receiptWhatsApp" :standalone="true" class="underline" rel="noopener" data-receipt-whatsapp>{{ __('order_page.transfer.whatsapp') }}</x-store.link></p>
                            @endif
                            <livewire:store.bank-transfer-receipt-form :order-id="$order->id" />
                            @if ($whatsappUrl)
                                <p><x-store.link :href="$whatsappUrl" :standalone="true" rel="noopener" class="underline">{{ __('order_states.whatsapp') }}</x-store.link></p>
                            @endif
                        </div>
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
                    @elseif ($paid)
                        <p class="type-body">{{ \Illuminate\Support\Facades\Lang::has('store.order_thanks.status_line.'.$order->status->value) ? __('store.order_thanks.status_line.'.$order->status->value) : ($state['paymentState'] === \App\Enums\OrderPaymentState::Received ? __('store.order_thanks.paid') : __('store.order_thanks.received')) }}</p>
                    @endif
                </x-slot:action>
            </x-store.order-confirmation-summary>

            @if ($withdrawalExempt)
                <p class="type-body border-t border-border pt-stack" data-withdrawal-exempt>{{ __('store.cart.withdrawal_exempt') }}</p>
            @endif

            @if ($withdrawalLines !== [])
                <ul role="list" class="type-body flex flex-col gap-list-item" data-withdrawal-lines>
                    @foreach ($withdrawalLines as $line)
                        <li class="break-words">{{ $line['text'] }}</li>
                    @endforeach
                </ul>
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

            @if ($timelineSteps !== [])
                <div class="flex min-w-0 flex-col gap-stack border-t border-border pt-stack">
                    <h2 class="type-section-title break-words">{{ __('store.order_page.timeline') }}</h2>
                    <x-store.order-timeline :steps="$timelineSteps" :carrier="$timelineParcel['carrier'] ?? null" :tracking-number="$timelineParcel['number'] ?? null" :tracking-url="$timelineParcel['url'] ?? null" />
                </div>
            @endif

            @include('store.order.summary', ['summary' => $summary])

            @if ($summaryDocuments || $order->status !== \App\Enums\OrderStatus::Cancelled)
                <div id="order-documents" class="flex min-w-0 scroll-mt-4 flex-col gap-stack empty:hidden">
                    @if ($summaryDocuments)
                        <livewire:store.order-documents :order-id="$order->id" />
                    @endif
                    @if ($order->status !== \App\Enums\OrderStatus::Cancelled)
                        <livewire:store.order-documents-panel :order-id="$order->id" />
                    @endif
                </div>
            @endif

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

            @if ($summary['contacts'] !== [])
                <div class="type-body flex flex-wrap items-center gap-x-4 border-t border-border pt-stack" data-order-contacts>
                    <span class="type-eyebrow">{{ __('order_page.summary.contact') }}</span>
                    @foreach ($summary['contacts'] as $contact)
                        <x-store.link :href="$contact['url']" :standalone="true" class="underline">{{ $contact['label'] }}</x-store.link>
                    @endforeach
                </div>
            @endif

            @if ($order->user_id === null && ! \Illuminate\Support\Facades\Auth::check())
                <livewire:store.create-account-offer :order-id="$order->id" />
            @endif

            <x-store.offer-list :offers="$offers" placement="thank_you" />

            <div>
                <x-store.button variant="secondary" class="w-full sm:w-auto" :href="app(\App\Services\Routing\ContentUrl::class)->home()">{{ __('store.order_thanks.back') }}</x-store.button>
            </div>
        </div>
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
