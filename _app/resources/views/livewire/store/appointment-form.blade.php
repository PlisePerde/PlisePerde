<div class="flex max-w-2xl min-w-0 flex-col gap-group">
    @if ($sent)
        <x-store.alert variant="success" data-form-done>{{ __('store.appointment.sent') }}</x-store.alert>
    @else
        <form wire:submit="submit" class="flex min-w-0 flex-col gap-field-gap" novalidate>
            <x-store.error-summary />
            <x-store.honeypot model="website" />
            <x-store.turnstile />
            <x-store.field name="kind" :label="__('store.appointment.kind')" :error="null">
                <x-store.select name="kind" wire:model.live="kind">
                    @foreach (config('appointments.public_kinds') as $option)
                        <option value="{{ $option }}">{{ __('mail.appointment.kind.'.$option) }}</option>
                    @endforeach
                </x-store.select>
            </x-store.field>
            <x-store.field name="name" :label="__('store.appointment.name')" :error="$errors->first('name') ?: null">
                <x-store.input name="name" wire:model="name" autocomplete="name" :error="$errors->first('name') ?: null" />
            </x-store.field>
            <x-store.field name="phone" :label="__('store.checkout.phone')" :error="$errors->first('phone') ?: null">
                <x-store.phone-input :countries="$this->phoneCountryOptions()" :country="$phoneCountry" :error="$errors->first('phone') ?: null" />
            </x-store.field>
            <x-store.field name="email" :optional="true" :label="__('store.checkout.email')" :error="$errors->first('email') ?: null">
                <x-store.input name="email" type="email" wire:model="email" autocomplete="email" :error="$errors->first('email') ?: null" />
            </x-store.field>
            @if ($needsArea)
                @include('store.checkout.place-search', ['box' => 'deliveryPlace'])
                <x-store.field name="provinceId" :label="__('store.checkout.province')" :error="$errors->first('provinceId') ?: null">
                    <x-store.select name="provinceId" wire:model.live="provinceId" :error="$errors->first('provinceId') ?: null">
                        <option value="">—</option>
                        @foreach ($provinces as $province)
                            <option value="{{ $province->id }}">{{ $province->name }}</option>
                        @endforeach
                    </x-store.select>
                </x-store.field>
                <x-store.field name="districtId" :label="__('store.checkout.district')" :error="$errors->first('districtId') ?: null">
                    <x-store.select name="districtId" wire:model.live="districtId" :error="$errors->first('districtId') ?: null">
                        <option value="">—</option>
                        @foreach ($districts as $district)
                            <option value="{{ $district->id }}">{{ $district->name }}</option>
                        @endforeach
                    </x-store.select>
                </x-store.field>
                <x-store.field name="addressLine" :label="__('store.appointment.address')" :error="$errors->first('addressLine') ?: null">
                    <x-store.input name="addressLine" wire:model="addressLine" autocomplete="street-address" :error="$errors->first('addressLine') ?: null" />
                </x-store.field>
                @if ($outside)
                    <x-store.alert variant="danger">{{ __('store.appointment.outside', ['provinces' => $areaNames]) }}
                        @if ($guideUrl !== null)
                            <x-store.link class="tap inline-flex min-h-11 items-center underline" :href="$guideUrl" data-measure-guide>{{ __('service_visits.measure_guide') }}</x-store.link>
                        @endif
                        @if ($whatsappUrl !== null)
                            <x-store.link class="tap inline-flex min-h-11 items-center underline" :href="$whatsappUrl">{{ __('store.appointment.whatsapp') }}</x-store.link>
                        @endif
                    </x-store.alert>
                @endif
            @endif
            <x-store.field name="preferredDate" :label="__('store.appointment.date')" :error="$errors->first('preferredDate') ?: null">
                <x-store.select name="preferredDate" wire:model.live="preferredDate" :error="$errors->first('preferredDate') ?: null">
                    <option value="">{{ __('service_visits.choose_day') }}</option>
                    @foreach ($dayOptions as $date => $label)
                        <option value="{{ $date }}">{{ $label }}</option>
                    @endforeach
                </x-store.select>
            </x-store.field>
            <x-store.field name="preferredSlot" :label="__('store.appointment.slot')" :error="$errors->first('preferredSlot') ?: null">
                <x-store.select name="preferredSlot" wire:model="preferredSlot" :error="$errors->first('preferredSlot') ?: null">
                    @foreach ($dayParts as $slot)
                        <option value="{{ $slot }}">{{ __('store.appointment.slots.'.$slot) }}</option>
                    @endforeach
                </x-store.select>
            </x-store.field>
            @if ($asksPartySize)
                <x-store.field name="partySize" :optional="true" :label="__('store.appointment.party')" :error="$errors->first('partySize') ?: null">
                    <x-store.input name="partySize" type="number" inputmode="numeric" wire:model="partySize" :error="$errors->first('partySize') ?: null" />
                </x-store.field>
            @endif
            @if ($interestOptions !== [])
                <x-store.fieldset :legend="__('service_visits.interests')" legend-class="type-label" gap="gap-2" data-interests>
                    @foreach ($interestOptions as $id => $label)
                        <x-store.checkbox name="interests" :value="$id" :label="$label" wire:model="interests" />
                    @endforeach
                </x-store.fieldset>
            @endif
            @if ($asksPhoto)
                <x-store.file-uploader name="photos" :label="__('service_visits.photo')" :hint="__('service_visits.photo_hint', ['count' => $maxPhotos])" :error="$errors->first('photos') ?: $errors->first('photos.*') ?: null" :accept="app(\App\Services\Security\UploadImageTypes::class)->mimes()" :max-bytes="app(\App\Settings\SecuritySettings::class)->uploadFieldLimitKilobytes() * 1024" :max-files="$maxPhotos" wire:model="photos" />
            @endif
            <x-store.field name="note" :optional="true" :label="__('store.appointment.note')" :error="$errors->first('note') ?: null">
                <x-store.textarea name="note" wire:model="note" rows="4" :error="$errors->first('note') ?: null" />
            </x-store.field>
            <div data-marketing-consent><x-store.checkbox name="marketingConsent" align="start" :label="__('service_visits.marketing_consent')" wire:model="marketingConsent" /></div>
            @if ($failure)
                <x-store.alert variant="danger">{{ $failure }}</x-store.alert>
            @endif
            <x-store.button type="submit" variant="primary" :disabled="$outside">{{ __('store.appointment.submit') }}</x-store.button>
            <x-store.privacy-notice />
        </form>
    @endif
</div>
