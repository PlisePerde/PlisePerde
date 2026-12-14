@php
    $sgFormsOptions = [['value' => 'a', 'label' => $long['label']], ['value' => 'b', 'label' => $long['word']]];
    $sgFormsItems = [['label' => $long['code'], 'href' => '#main'], ['label' => $long['title'], 'disabled' => true]];
    $sgFormsMessages = ['sg-l-field-input' => $long['error'], 'sg-l-group' => $long['code']];
    $sgFormsCountries = ['DE' => $long['word'].' (+49)'];
    $sgFormsCountries2 = ['DE' => $long['word']];
    $sgFormsOptions2 = [['value' => 'a', 'label' => $long['word']], ['value' => 'b', 'label' => $long['code']]];
    $sgFormsSuggestions = [['value' => 'a', 'label' => $long['word'].', '.$long['code'], 'fields' => ['province' => 'A', 'district' => 'B', 'street' => $long['word'], 'postal_code' => '00000']]];
    $sgFormsValues = ['province' => $long['word'], 'district' => $long['word'], 'street' => $long['code'], 'postal_code' => '12345'];
    $sgFormsFieldErrors = ['postal_code' => $long['error']];
    $sgFormsFiles = [['name' => $long['code'].'.pdf', 'size' => '1.234.567 KB', 'progress' => 45], ['name' => $long['word'].'.pdf', 'size' => '90 KB', 'error' => $long['error']]];
    $sgFormsSteps = [['key' => 'sg-l-a', 'label' => $long['title']], ['key' => 'sg-l-b', 'label' => $long['word']]];
    $sgFormsRoles = ['a' => $long['title'], 'b' => $long['code']];
    $sgFormsFieldErrors2 = ['name' => $long['error']];
    $sgFormsFieldErrors3 = ['email' => $long['error']];
@endphp

<div class="sg-long" data-specimen="long" data-specimen-of="button" id="sg-l-button" lang="{{ $german }}">
    <x-store.button>{{ $long['title'] }}</x-store.button>
    <x-store.button variant="secondary" size="lg">{{ $long['word'] }}</x-store.button>
    <x-store.button variant="link">{{ $long['code'] }}</x-store.button>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="icon-button" id="sg-l-icon-button" lang="{{ $german }}">
    <x-store.icon-button icon="x-mark" :label="$long['title']" />
    <x-store.icon-button icon="heart" :label="$long['title']" variant="outline" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="link" id="sg-l-link" lang="{{ $german }}">
    <p class="type-body"><x-store.link href="#main" class="link-text">{{ $long['title'] }} {{ $long['code'] }}</x-store.link></p>
    <x-store.link href="#main" :standalone="true" icon="arrow-right" icon-position="end">{{ $long['word'] }}</x-store.link>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="button-group" id="sg-l-button-group" lang="{{ $dutch }}">
    <x-store.button-group :label="$long['label']" mode="single" name="sg-l-view" selected="a" :options="$sgFormsOptions" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="split-button" id="sg-l-split-button" lang="{{ $german }}">
    <x-store.split-button id="sg-l-split" :label="$long['title']" :items="$sgFormsItems" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="toggle-button" id="sg-l-toggle-button" lang="{{ $dutch }}">
    <x-store.toggle-button name="sg-l-toggle" :label="$long['label']" :pressed="true" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="chip" id="sg-l-chip" lang="{{ $german }}">
    <div class="flex flex-wrap gap-action">
        <x-store.chip href="#main" :selected="true">{{ $long['title'] }}</x-store.chip>
        <x-store.chip>{{ $long['code'] }}</x-store.chip>
        <x-store.chip :removable="true" :remove-label="$long['title']">{{ $long['word'] }}</x-store.chip>
        <x-store.chip :disabled="true">{{ $long['label'] }}</x-store.chip>
    </div>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="filter-chip" id="sg-l-filter-chip" lang="{{ $german }}">
    <x-store.filter-chip :label="$long['title']" />
    <x-store.filter-chip :label="$long['code']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="submit-button" id="sg-l-submit-button" lang="{{ $german }}">
    <form method="post" action="#main" x-data x-on:submit.prevent class="flex flex-col gap-action">
        <x-store.submit-button id="sg-l-submit" :hint="true" :busy-label="$long['title']" :slow-message="$long['text']">{{ $long['title'] }} · {{ $amount }}</x-store.submit-button>
    </form>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="field" id="sg-l-field" lang="{{ $german }}">
    <x-store.field name="sg-l-field-input" :label="$long['title']" :hint="$long['text']" :error="$long['error']" required>
        <x-store.input name="sg-l-field-input" :value="$long['code']" :hint="$long['text']" :error="$long['error']" />
    </x-store.field>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="input" id="sg-l-input" lang="{{ $german }}">
    <x-store.input name="sg-l-input-value" :value="$long['code']" :aria-label="$long['title']" />
    <x-store.input name="sg-l-input-placeholder" :placeholder="$long['title']" :aria-label="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="textarea" id="sg-l-textarea" lang="{{ $dutch }}">
    <x-store.textarea name="sg-l-textarea-value" rows="3" :aria-label="$long['label']">{{ $long['text'] }} {{ $long['code'] }}</x-store.textarea>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="select" id="sg-l-select" lang="{{ $german }}">
    <x-store.select name="sg-l-select-value" :options="$options" selected="a" :aria-label="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="checkbox" id="sg-l-checkbox" lang="{{ $german }}">
    <x-store.checkbox name="sg-l-check" :label="$long['title']" :count="1234567" />
    <x-store.checkbox name="sg-l-check-described" :label="$long['word']" :description="$long['text']" :error="$long['error']" :hint="$long['code']">
        <x-slot:trailing><span class="type-price">{{ $amount }}</span></x-slot:trailing>
    </x-store.checkbox>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="radio" id="sg-l-radio" lang="{{ $german }}">
    <x-store.radio name="sg-l-radio-value" value="1" :label="$long['title']" :count="1234567" />
    <x-store.radio name="sg-l-radio-value" value="2" :label="$long['code']" :description="$long['text']" :error="$long['error']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="switch" id="sg-l-switch" lang="{{ $german }}">
    <x-store.switch name="sg-l-switch-value" :label="$long['title']" :hint="$long['code']" :error="$long['error']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="fieldset" id="sg-l-fieldset" lang="{{ $german }}">
    <x-store.fieldset :legend="$long['title']" :hint="$long['text']" :error="$long['error']" name="sg-l-group" boxed>
        <x-store.radio name="sg-l-group-radio" value="1" :label="$long['code']" />
    </x-store.fieldset>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="error-summary" id="sg-l-error-summary" lang="{{ $german }}">
    <x-store.error-summary :messages="$sgFormsMessages" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="helper-text" id="sg-l-helper-text" lang="{{ $german }}">
    <x-store.helper-text kind="legal">{{ $long['text'] }} {{ $long['code'] }}</x-store.helper-text>
    <x-store.helper-text tone="danger">{{ $long['error'] }}</x-store.helper-text>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="input-group" id="sg-l-input-group" lang="{{ $german }}">
    <x-store.input-group name="sg-l-ig" :label="$long['title']" prefix="https://" suffix=".example" :value="$long['code']" :clearable="true" :hint="$long['text']" :maxlength="80" :counter="true" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="password-field" id="sg-l-password-field" lang="{{ $german }}">
    <x-store.password-field name="sg-l-password" :label="$long['title']" :meter="true" :hint="$long['text']" :error="$long['error']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="otp-field" id="sg-l-otp-field" lang="{{ $german }}">
    <x-store.otp-field name="sg-l-otp" :label="$long['title']" :length="8" :hint="$long['text']" :error="$long['error']">
        <x-slot:resend><x-store.button variant="ghost" size="sm">{{ $long['label'] }}</x-store.button></x-slot:resend>
    </x-store.otp-field>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="phone-input" id="sg-l-phone-input" lang="{{ $german }}">
    <x-store.field name="sg-l-phone" :label="$long['title']"><x-store.phone-input name="sg-l-phone" :countries="$sgFormsCountries" country="DE" :hint="$long['text']" /></x-store.field>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="combobox" id="sg-l-combobox" lang="{{ $german }}">
    <x-store.combobox name="sg-l-combo" :label="$long['title']" :options="$options" selected="a" :hint="$long['text']" :error="$long['error']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="country-select" id="sg-l-country-select" lang="{{ $german }}">
    <x-store.country-select name="sg-l-country" :label="$long['title']" :countries="$sgFormsCountries2" selected="DE" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="postal-code-field" id="sg-l-postal-code-field" lang="{{ $dutch }}">
    <x-store.postal-code-field name="sg-l-postal" :label="$long['label']" country="NL" value="1012 AB" :hint="$long['text']" :error="$long['error']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="multi-select" id="sg-l-multi-select" lang="{{ $german }}">
    <x-store.multi-select name="sg-l-multi" :label="$long['title']" :options="$sgFormsOptions2" :selected="['a', 'b']" :hint="$long['text']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="address-autocomplete" id="sg-l-address-autocomplete" lang="{{ $german }}">
    <x-store.address-autocomplete name="sg-l-address" prefix="sgl_" :label="$long['title']" :suggestions="$sgFormsSuggestions" :values="$sgFormsValues" :field-errors="$sgFormsFieldErrors" :hint="$long['text']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="currency-input" id="sg-l-currency-input" lang="{{ $german }}">
    <x-store.currency-input name="sg-l-currency" :label="$long['title']" :minor="123456789" :hint="$long['text']" :error="$long['error']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="number-stepper" id="sg-l-number-stepper" lang="{{ $german }}">
    <x-store.number-stepper name="sg-l-stepper" :label="$long['title']" :value="1234567" unit="cm" :hint="$long['text']" :error="$long['error']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="dimension-input" id="sg-l-dimension-input" lang="{{ $german }}">
    <x-store.dimension-input name="sg-l-dimension" :label="$long['title']" :min="20" :max="240" :value="240" :error="$long['error']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="slider" id="sg-l-slider" lang="{{ $german }}">
    <x-store.slider name="sg-l-slider-value" :label="$long['title']" :min="0" :max="1234567" :value="1234567" unit="mm" :hint="$long['text']" :error="$long['error']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="price-range" id="sg-l-price-range" lang="{{ $german }}">
    <x-store.price-range name="sg-l-range" :label="$long['title']" :min="0" :max="123456789" :low="0" :high="123456789" :hint="$long['text']" :error="$long['error']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="date-picker" id="sg-l-date-picker" lang="{{ $german }}">
    <x-store.date-picker name="sg-l-date" :label="$long['title']" value="2026-12-24" :hint="$long['text']" :error="$long['error']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="date-range-picker" id="sg-l-date-range-picker" lang="{{ $german }}">
    <x-store.date-range-picker name="sg-l-range-date" :label="$long['title']" start="2026-11-01" end="2026-11-30" :hint="$long['text']" :error="$long['error']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="time-picker" id="sg-l-time-picker" lang="{{ $german }}">
    <x-store.time-picker name="sg-l-time" :label="$long['title']" value="09:30" :hint="$long['text']" :error="$long['error']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="file-uploader" id="sg-l-file-uploader" lang="{{ $german }}">
    <x-store.file-uploader name="sg-l-files" :label="$long['title']" :accept="['.pdf']" :max-files="3" :hint="$long['text']" :error="$long['error']" :files="$sgFormsFiles" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="content-switcher" id="sg-l-content-switcher" lang="{{ $german }}">
    <x-store.content-switcher name="sg-l-switcher" :label="$long['title']" :options="$options" selected="a" :hint="$long['text']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="form-stepper" id="sg-l-form-stepper" lang="{{ $german }}">
    <x-store.form-stepper :label="$long['title']" :steps="$sgFormsSteps" x-on:submit.prevent :submit-label="$long['label']">
        <section data-form-step="sg-l-a"><p class="type-body">{{ $long['text'] }}</p></section>
        <section data-form-step="sg-l-b"><p class="type-body">{{ $long['code'] }}</p></section>
    </x-store.form-stepper>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="gift-note" id="sg-l-gift-note" lang="{{ $german }}">
    <x-store.gift-note name="sg_l_gift" :enabled="true" :value="$long['text']" :error="$long['error']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="coupon-field" id="sg-l-coupon-field" lang="{{ $german }}">
    <x-store.coupon-field name="sg_l_coupon" state="invalid" :code="$long['code']" :error="$long['error']" />
    <x-store.coupon-field name="sg_l_coupon_applied" state="applied" :code="$long['code']" :message="$long['text']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="newsletter-signup" id="sg-l-newsletter-signup" lang="{{ $german }}">
    <x-store.newsletter-signup :preview="true" id-prefix="sg-l-news" :title="$long['title']" :text="$long['text']" :error="$long['error']" :consent-error="$long['error']" privacy-href="#main" />
</div>
<div class="sg-long on-inverse bg-surface-inverse" data-specimen="long" data-specimen-of="newsletter-band" id="sg-l-newsletter-band" lang="{{ $german }}">
    <x-store.newsletter-band :failure="$long['error']" :email-error="$long['error']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="job-application-form" id="sg-l-job-application-form" lang="{{ $german }}">
    <x-store.job-application-form :roles="$sgFormsRoles" :preview="true" id-prefix="sg-l-job" :title="$long['title']" :field-errors="$sgFormsFieldErrors2" selected-role="a" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="quote-request-form" id="sg-l-quote-request-form" lang="{{ $german }}">
    <x-store.quote-request-form :products="$sgFormsRoles" :preview="true" id-prefix="sg-l-quote" :title="$long['title']" :field-errors="$sgFormsFieldErrors3" selected-product="a" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="stock-alert-form" id="sg-l-stock-alert-form" lang="{{ $german }}">
    <x-store.stock-alert-form id="sg-l-stock" action="requestStockAlert" model="stockAlertLongEmail" :hint="$long['text']" :sent="true" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="region-selector" id="sg-l-region-selector" lang="{{ $german }}">
    <x-store.region-selector id="sg-l-region" />
</div>
