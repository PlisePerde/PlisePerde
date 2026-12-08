<div class="flex min-w-0 flex-col gap-stack border-t border-border pt-stack empty:hidden" data-order-returns>
    @if ($delivered || $requests !== [])
        <h2 class="type-section-title break-words">{{ __('returns.panel.title') }}</h2>
        @if ($message)
            <x-store.alert :variant="$failed ? 'danger' : 'info'">{{ $message }}</x-store.alert>
        @endif

        @foreach ($requests as $request)
            <div class="flex min-w-0 flex-col gap-stack border border-border p-card break-words" wire:key="return-{{ $request['id'] }}">
                <p class="type-card-title">{{ $request['reason'] }} · {{ $request['status'] }}</p>
                @if ($request['note'])
                    <p class="type-body">{{ __('returns.page.staff_note') }}: {{ $request['note'] }}</p>
                @endif
                @if ($request['code'])
                    <p class="type-body">{{ __('returns.page.shipping_code') }}: <span class="type-data wrap-anywhere">{{ $request['code'] }}</span></p>
                @endif
                @if ($request['proof'])
                    <p class="type-body" data-shipment-proof>{{ $request['proof'] }}</p>
                @endif
                @if ($request['can_prove'])
                    <form wire:submit="sendProof('{{ $request['id'] }}')" class="flex min-w-0 flex-col gap-stack" data-error-title-prefix="{{ __('ds2_checkout.error_title_prefix') }}" novalidate>
                        <x-store.error-summary />
                        <x-store.field :name="'proof-'.$request['id']" :label="__('consumer_rights.proof.reference')" :hint="__('consumer_rights.proof.hint')" :error="$errors->first('proofs.'.$request['id']) ?: null">
                            <x-store.input :name="'proof-'.$request['id']" wire:model="proofs.{{ $request['id'] }}" autocomplete="off" maxlength="128" />
                        </x-store.field>
                        <x-store.submit-button :id="'proof-submit-'.$request['id']" variant="secondary" size="md" :target="'sendProof(\''.$request['id'].'\')'" :slow-message="__('ds2_checkout.still_processing')">{{ __('consumer_rights.proof.send') }}</x-store.submit-button>
                    </form>
                @endif
                @if ($request['refunded'])
                    <p class="type-body">{{ $request['refunded'] }}</p>
                @endif
                @if ($request['account'])
                    <p class="type-body">{{ $request['account'] }}</p>
                @endif
                @if ($request['exchange_url'])
                    <x-store.link :href="$request['exchange_url']" :standalone="true" class="type-body self-start underline">{{ __('returns.page.exchange_link') }}</x-store.link>
                @endif
                @if ($request['can_reply'])
                    <form wire:submit="reply('{{ $request['id'] }}')" class="flex min-w-0 flex-col gap-stack" data-error-title-prefix="{{ __('ds2_checkout.error_title_prefix') }}" novalidate>
                        <x-store.error-summary />
                        <x-store.field :name="'reply-'.$request['id']" :label="__('returns.page.reply_message')" :error="$errors->first('replies.'.$request['id']) ?: null">
                            <x-store.textarea :name="'reply-'.$request['id']" wire:model="replies.{{ $request['id'] }}" rows="3" maxlength="2000" />
                        </x-store.field>
                        <x-store.submit-button :id="'reply-submit-'.$request['id']" variant="secondary" size="md" :target="'reply(\''.$request['id'].'\')'" :slow-message="__('ds2_checkout.still_processing')">{{ __('returns.page.reply') }}</x-store.submit-button>
                    </form>
                @endif
                @if ($request['can_account'])
                    <form wire:submit="saveAccount('{{ $request['id'] }}')" class="grid grid-cols-1 gap-stack sm:grid-cols-2" data-error-title-prefix="{{ __('ds2_checkout.error_title_prefix') }}" novalidate>
                        <x-store.error-summary />
                        <x-store.field :name="'holder-'.$request['id']" :label="__('returns.page.holder')">
                            <x-store.input :name="'holder-'.$request['id']" wire:model="holders.{{ $request['id'] }}" autocomplete="name" maxlength="255" />
                        </x-store.field>
                        <x-store.field :name="'iban-'.$request['id']" :label="__('returns.page.iban')">
                            <x-store.input :name="'iban-'.$request['id']" wire:model="ibans.{{ $request['id'] }}" autocomplete="off" maxlength="42" />
                        </x-store.field>
                        <x-store.submit-button :id="'iban-submit-'.$request['id']" variant="secondary" size="md" :target="'saveAccount(\''.$request['id'].'\')'" :slow-message="__('ds2_checkout.still_processing')">{{ __('returns.page.iban_action') }}</x-store.submit-button>
                    </form>
                @endif
                @if ($request['can_cancel'])
                    <div><x-store.button class="max-sm:w-full" type="button" variant="ghost" wire:click="withdrawRequest('{{ $request['id'] }}')" wire:confirm="{{ __('returns.page.cancel_confirm') }}">{{ __('returns.page.cancel') }}</x-store.button></div>
                @endif
            </div>
        @endforeach

        @if ($withdrawable !== [] && $withdrawalStep === 0)
            <div><x-store.button class="max-sm:w-full" type="button" variant="primary" wire:click="startWithdrawal" data-withdraw-button>{{ __('withdrawal.button') }}</x-store.button></div>
        @elseif ($withdrawable !== [])
            <x-store.withdrawal-statement :lines="$withdrawable" :step="$withdrawalStep" :pieces="$withdrawalPieces" :number="$orderNumber" :email="$orderEmail" />
        @endif

        @if ($withdrawalStep > 0)
        @elseif ($canRequest && ! $open)
            <p class="type-body">{{ __('returns.panel.intro') }}</p>
            <div><x-store.button class="max-sm:w-full" type="button" variant="secondary" wire:click="$set('open', true)">{{ __('returns.panel.open') }}</x-store.button></div>
        @elseif ($canRequest)
            <form wire:submit="submit" class="flex min-w-0 flex-col gap-stack" data-error-title-prefix="{{ __('ds2_checkout.error_title_prefix') }}" novalidate>
                <x-store.error-summary />
                <x-store.field name="return-reason" :label="__('returns.form.reason')" :error="$errors->first('reason') ?: null" required>
                    <x-store.select name="return-reason" wire:model.live="reason" :options="['' => '—'] + $reasons" />
                </x-store.field>
                @if ($selected)
                    @foreach ($lines as $line)
                        @php($blocked = $line->blockedReason($selected))
                        <div class="flex min-w-0 flex-col gap-action" wire:key="return-line-{{ $line->itemId }}">
                            <x-store.field :name="'quantity-'.$line->itemId" :label="__('returns.form.quantity', ['title' => $line->title])" :hint="$blocked === null ? __('returns.form.available', ['count' => $line->available]) : __('returns.blocked.'.$blocked)">
                                <x-store.input :name="'quantity-'.$line->itemId" type="number" inputmode="numeric" min="0" :max="$line->available" wire:model="quantities.{{ $line->itemId }}" :disabled="$blocked !== null" />
                            </x-store.field>
                            @if ($selected === \App\Enums\ReturnReason::WrongSize && $blocked === null)
                                <div class="grid grid-cols-1 gap-stack sm:grid-cols-2">
                                    <x-store.field :name="'width-'.$line->itemId" :label="__('returns.form.measured_width')"><x-store.input :name="'width-'.$line->itemId" type="number" inputmode="numeric" min="1" wire:model="widths.{{ $line->itemId }}" /></x-store.field>
                                    <x-store.field :name="'height-'.$line->itemId" :label="__('returns.form.measured_height')"><x-store.input :name="'height-'.$line->itemId" type="number" inputmode="numeric" min="1" wire:model="heights.{{ $line->itemId }}" /></x-store.field>
                                </div>
                            @endif
                        </div>
                    @endforeach
                @endif
                <x-store.field name="return-description" :label="__('returns.form.description')" :hint="$reason === 'withdrawal' ? __('returns.form.description_optional') : null" :error="$errors->first('description') ?: null">
                    <x-store.textarea name="return-description" wire:model="description" rows="4" maxlength="2000" />
                </x-store.field>
                <x-store.field name="return-channel" :label="__('returns.form.contact_channel')">
                    <x-store.select name="return-channel" wire:model="contactChannel" :options="['' => '—'] + $channels" />
                </x-store.field>
                <x-store.file-uploader name="return-photos" :label="__('returns.form.photos')" :error="$errors->first('photos') ?: ($errors->first('photos.*') ?: null)" :accept="['image/jpeg', 'image/png', 'image/webp']" :max-bytes="app(\App\Settings\SecuritySettings::class)->uploadFieldLimitKilobytes() * 1024" :max-files="app(\App\Settings\ReturnSettings::class)->max_photos" wire:model="photos" />
                <x-store.submit-button id="return-submit" variant="primary" size="md" target="submit" :slow-message="__('ds2_checkout.still_processing')">{{ __('returns.form.submit') }}</x-store.submit-button>
            </form>
        @endif
    @endif
</div>
