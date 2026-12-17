{{-- The bank page (spec 098 §4): the written guide on the left with its steps as numbered squares, the account slips on the right. A slip's IBAN is set in fours and copied with one press; without a script it stays selectable text. --}}
<section class="container-page section-space-bottom grid min-w-0 grid-cols-1 gap-section lg:grid-cols-12" aria-labelledby="bank-accounts-heading" data-bank-accounts>
    @if ($blocks !== [])
        <div class="step-list min-w-0 lg:col-span-5" data-bank-guide>
            <x-store.content-blocks :blocks="$blocks" />
        </div>
    @endif

    {{-- A visitor comes for the IBAN: on a phone the slips come first, on a wide screen they stay in view beside the guide. --}}
    <div @class(['order-first flex min-w-0 flex-col gap-group self-start lg:order-none lg:sticky lg:top-24', 'lg:col-span-7' => $blocks !== [], 'lg:col-span-12' => $blocks === []])>
        <h2 id="bank-accounts-heading" class="type-section-title break-words">{{ __('store.corporate.bank.heading') }}</h2>
        @foreach ($accounts as $account)
            @php($iban = trim(chunk_split($account['iban'], 4, ' ')))
            <article class="flex min-w-0 flex-col border border-border-emphasis bg-surface" aria-labelledby="bank-{{ $loop->iteration }}-name" data-bank-slip="{{ $account['currency_code'] }}">
                <header class="flex min-w-0 items-center justify-between gap-stack border-b border-border p-card">
                    <h3 id="bank-{{ $loop->iteration }}-name" class="type-section-title min-w-0 break-words">{{ $account['bank_name'] }}</h3>
                    <span class="type-data shrink-0 bg-surface-inverse px-2 py-1 tabular-nums text-text-inverse"><span class="sr-only">{{ __('store.corporate.bank.currency') }}: </span>{{ $account['currency_code'] }}</span>
                </header>
                <div class="flex min-w-0 flex-col gap-stack p-card" x-data="copyText(@js($account['iban']))">
                    <p class="type-eyebrow text-text-muted">{{ __('store.corporate.bank.iban') }}</p>
                    <p class="type-price-lg select-all tabular-nums" data-bank-iban><bdi dir="ltr" class="wrap-anywhere">{{ $iban }}</bdi></p>
                    <x-store.button variant="primary" size="lg" class="w-full gap-2" x-on:click="copy()" data-bank-copy>
                        <x-store.icon name="document-duplicate" size="sm" x-show="! copied" />
                        <x-store.icon name="check" size="sm" x-show="copied" x-cloak />
                        <span x-text="copied ? {{ \Illuminate\Support\Js::from(__('store.corporate.bank.copied')) }} : {{ \Illuminate\Support\Js::from(__('store.corporate.bank.copy')) }}">{{ __('store.corporate.bank.copy') }}</span>
                    </x-store.button>
                    <p class="sr-only" role="status" x-text="copied ? @js(__('store.corporate.bank.copied')) : ''"></p>
                    <p class="type-caption text-danger" role="alert" x-show="failed" x-cloak>{{ __('store.corporate.bank.copy_failed') }}</p>
                </div>
                <dl class="flex min-w-0 items-center justify-between gap-stack border-t border-border p-card" x-data="copyText(@js($account['account_holder']))">
                    <div class="flex min-w-0 flex-col gap-title-desc-tight">
                        <dt class="type-eyebrow text-text-muted">{{ __('store.corporate.bank.holder') }}</dt>
                        <dd class="type-card-title break-words select-all" data-bank-holder>{{ $account['account_holder'] }}</dd>
                    </div>
                    <x-store.icon-button :label="__('store.corporate.bank.copy_holder')" variant="outline" x-on:click="copy()" data-bank-copy-holder>
                        <x-store.icon name="document-duplicate" x-show="! copied" />
                        <x-store.icon name="check" x-show="copied" x-cloak />
                    </x-store.icon-button>
                </dl>
            </article>
        @endforeach
    </div>
</section>
