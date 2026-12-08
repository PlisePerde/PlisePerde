@php
    $sgCountries = ['TR' => 'Türkiye', 'DE' => 'Germany', 'FR' => 'France', 'NL' => 'Netherlands', 'US' => 'United States', 'GB' => 'United Kingdom', 'IE' => 'Ireland of the Long Official Name Used for Wrapping'];
    $sgTags = [['value' => 'oak', 'label' => 'Oak'], ['value' => 'pine', 'label' => 'Pine'], ['value' => 'beech', 'label' => 'Beech'], ['value' => 'walnut', 'label' => 'Walnut'], ['value' => 'long', 'label' => 'Walnut with a very long descriptive name that keeps going to test wrapping']];
    $sgMenu = [
        ['label' => 'Save as draft', 'attributes' => ['data-sg' => 'draft']],
        ['label' => 'Duplicate', 'attributes' => ['data-sg' => 'copy']],
        ['label' => 'Open the full description in a new view', 'href' => '/'],
        ['label' => 'Archive (not available)', 'disabled' => true],
    ];
    $sgSteps = [['key' => 'size', 'label' => 'Size'], ['key' => 'contact', 'label' => 'Contact'], ['key' => 'notes', 'label' => 'Notes']];
    $sgViewOptions = [['value' => 'grid', 'label' => 'Grid', 'icon' => 'squares-2x2'], ['value' => 'list', 'label' => 'List', 'icon' => 'list-bullet'], ['value' => 'map', 'label' => 'Map', 'disabled' => true]];
    $sgSideOptions = [['value' => 'left', 'label' => 'Left'], ['value' => 'top', 'label' => 'Top'], ['value' => 'right', 'label' => 'Right']];
    $sgLargeOptions = [['value' => 'a', 'label' => 'A segment with a long label'], ['value' => 'b', 'label' => 'Another long segment label']];
    $sgExitMenu = [['label' => 'Save and exit', 'attributes' => ['data-sg' => 'exit']]];
    $sgOneStep = [['key' => 'only', 'label' => 'One step']];
@endphp

<div class="flex flex-col gap-6" data-styleguide-fields-button-group>
    <h3 class="heading-card">Button Group</h3>
    <p class="text-sm text-text-muted">Attached buttons: a set of actions, or a segmented toggle with aria-pressed. Focus: Tab moves between buttons, the focused one rises above its neighbours.</p>
    <div class="specimens max-w-xl">
        <x-store.button-group label="Document actions">
            <x-store.button variant="secondary">Print</x-store.button>
            <x-store.button variant="secondary">Download</x-store.button>
            <x-store.button variant="secondary" aria-disabled="true">Share</x-store.button>
        </x-store.button-group>
        <x-store.button-group label="View mode" mode="single" name="sg-fld-view" selected="grid" :options="$sgViewOptions" />
        <x-store.button-group label="Window sides" mode="multiple" name="sg-fld-sides" :selected="['left', 'right']" size="sm" :options="$sgSideOptions" />
        <x-store.button-group label="Large" mode="single" size="lg" selected="b" :options="$sgLargeOptions" class="max-w-xs" />
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-fields-split-button>
    <h3 class="heading-card">Split Button</h3>
    <p class="text-sm text-text-muted">A main action plus a menu of secondary actions (APG menu button). Focus: the chevron opens with Enter, Space or Arrow Down; arrows, Home, End and type-ahead move; Escape closes and returns focus.</p>
    <div class="specimens max-w-xl">
        <div class="min-h-56"><x-store.split-button id="sg-fld-split-a" label="Add to Cart" :items="$sgMenu" /></div>
        <div class="min-h-56"><x-store.split-button id="sg-fld-split-b" label="Request Quote" variant="secondary" :items="$sgMenu" /></div>
        <div><x-store.split-button id="sg-fld-split-c" label="Continue" variant="dark" :items="$sgExitMenu" menu-label="Other ways to continue" /></div>
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-fields-toggle-button>
    <h3 class="heading-card">Toggle Button</h3>
    <p class="text-sm text-text-muted">One button that is on or off. The name stays the same, aria-pressed and the icon carry the state. Focus: Space or Enter toggles.</p>
    <div class="specimens max-w-xl">
        <div class="flex flex-wrap gap-3">
            <x-store.toggle-button name="sg-fld-fav-off" label="Favourite" icon="heart" icon-on="check" />
            <x-store.toggle-button name="sg-fld-fav-on" label="Favourite" icon="heart" icon-on="check" :pressed="true" />
            <x-store.toggle-button name="sg-fld-fav-disabled" label="Disabled" :disabled="true" />
            <x-store.toggle-button name="sg-fld-fav-plain" label="Without state word" :show-state="false" :pressed="true" />
        </div>
        <x-store.toggle-button name="sg-fld-long" label="Notify me about every price change of every fabric in my saved list" class="max-w-xs" />
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-fields-password-field>
    <h3 class="heading-card">Password Field</h3>
    <p class="text-sm text-text-muted">Show or hide, strength meter, Caps Lock hint. Focus: the eye button follows the field in tab order; the meter is a progressbar with a text level.</p>
    <div class="specimens max-w-xl">
        <x-store.password-field name="sg-fld-pw-new" label="New Password" :meter="true" />
        <x-store.password-field name="sg-fld-pw-filled" label="Strong Example" :meter="true" value="Wide Blinds 2026!" hint="Meter shows the level for the filled value after you type." />
        <x-store.password-field name="sg-fld-pw-current" label="Current Password" mode="current" />
        <x-store.password-field name="sg-fld-pw-error" label="Password With Error" error="The password is too short." />
        <x-store.password-field name="sg-fld-pw-disabled" label="Disabled Password" :disabled="true" value="secret" />
        <x-store.password-field name="sg-fld-pw-readonly" label="Read-only Password" :readonly="true" value="secret" />
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-fields-otp-field>
    <h3 class="heading-card">One-time Code Field</h3>
    <p class="text-sm text-text-muted">One box per digit with auto-advance, Backspace, arrows and paste splitting. Focus: the box selects its digit; the first box offers one-time-code autofill.</p>
    <div class="specimens max-w-xl">
        <x-store.otp-field name="sg-fld-otp" label="Verification Code" hint="We sent a six digit code by SMS.">
            <x-slot:resend><x-store.button variant="ghost" size="sm">Send the code again</x-store.button></x-slot:resend>
        </x-store.otp-field>
        <x-store.otp-field name="sg-fld-otp-partial" label="Partly Filled" value="123" :length="4" />
        <x-store.otp-field name="sg-fld-otp-error" label="Wrong Code" value="123456" error="The code is not correct." />
        <x-store.otp-field name="sg-fld-otp-disabled" label="Disabled Code" value="1234" :length="4" :disabled="true" />
        <x-store.otp-field name="sg-fld-otp-long" label="Eight Digit Code That Wraps On A Narrow Screen" :length="8" class="max-w-xs" />
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-fields-input-group>
    <h3 class="heading-card">Input Group</h3>
    <p class="text-sm text-text-muted">Prefix, suffix, icons, mask presets, a character counter that speaks near the limit, and a clear button. Focus: the whole group draws the focus outline.</p>
    <div class="specimens max-w-xl">
        <x-store.input-group name="sg-fld-ig-site" label="Web Address" prefix="https://" suffix=".com" placeholder="name" />
        <x-store.input-group name="sg-fld-ig-search" label="Search" icon-start="magnifying-glass" :clearable="true" value="Pleated blind" />
        <x-store.input-group name="sg-fld-ig-note" label="Order Note" :maxlength="60" :counter="true" value="Please call before delivery." hint="At most 60 characters." />
        <x-store.input-group name="sg-fld-ig-phone" label="Phone (mask: phone)" mask="phone" />
        <x-store.input-group name="sg-fld-ig-iban" label="IBAN (mask: iban)" mask="iban" />
        <x-store.input-group name="sg-fld-ig-card" label="Card Last Four (mask: card-last4)" mask="card-last4" />
        <x-store.input-group name="sg-fld-ig-date" label="Date (mask: date)" mask="date" />
        <x-store.input-group name="sg-fld-ig-error" label="Group With Error" suffix="cm" value="abc" error="Enter a number." />
        <x-store.input-group name="sg-fld-ig-disabled" label="Disabled Group" prefix="@" value="locked" :disabled="true" />
        <x-store.input-group name="sg-fld-ig-readonly" label="Read-only Group" suffix="mm" value="1200" :readonly="true" />
        <x-store.input-group name="sg-fld-ig-long" label="Long Value" icon-end="check-circle" value="A very long value that does not fit the field and must scroll inside the input instead of breaking the layout" class="max-w-xs" />
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-fields-multi-select>
    <h3 class="heading-card">Multi Select</h3>
    <p class="text-sm text-text-muted">APG multiselect combobox with removable tags, search, an optional maximum and select all. Focus: arrows move, Enter toggles, Backspace on an empty search removes the last tag, Escape closes.</p>
    <div class="specimens max-w-xl">
        <x-store.multi-select name="sg-fld-ms" label="Wood Types" :options="$sgTags" :selected="['oak', 'beech']" :select-all="true" hint="Choose as many as you like." />
        <x-store.multi-select name="sg-fld-ms-empty" label="Nothing Chosen Yet" :options="$sgTags" />
        <x-store.multi-select name="sg-fld-ms-max" label="At Most Two" :options="$sgTags" :selected="['oak', 'pine']" :max="2" />
        <x-store.multi-select name="sg-fld-ms-error" label="Required Choice" :options="$sgTags" error="Choose at least one." :required="true" />
        <x-store.multi-select name="sg-fld-ms-disabled" label="Disabled Choice" :options="$sgTags" :selected="['walnut']" :disabled="true" />
        <x-store.multi-select name="sg-fld-ms-loading" label="Loading Options" :options="[]" :loading="true" />
        <x-store.multi-select name="sg-fld-ms-long" label="Long Labels" :options="$sgTags" :selected="['long']" class="max-w-xs" />
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-fields-currency-input>
    <h3 class="heading-card">Currency Input</h3>
    <p class="text-sm text-text-muted">Localized decimals on screen, integer minor units in the form. Focus: the amount is formatted and kept inside min and max when the field is left.</p>
    <div class="specimens max-w-xl">
        <x-store.currency-input name="sg-fld-cur" label="Amount" :minor="125050" :min="1000" :max="50000000" />
        <x-store.currency-input name="sg-fld-cur-eur" label="Amount in Euro" currency="EUR" />
        <x-store.currency-input name="sg-fld-cur-error" label="Amount With Error" :minor="50" error="The amount is below the minimum." />
        <x-store.currency-input name="sg-fld-cur-disabled" label="Disabled Amount" :minor="990" :disabled="true" />
        <x-store.currency-input name="sg-fld-cur-readonly" label="Read-only Amount" :minor="123456789" :readonly="true" class="max-w-xs" />
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-fields-time-picker>
    <h3 class="heading-card">Time Picker</h3>
    <p class="text-sm text-text-muted">A 24-hour hour and minute select with a step; times outside min and max are disabled. Focus: each select keeps the native picker.</p>
    <div class="specimens max-w-xl">
        <x-store.time-picker name="sg-fld-time" label="Appointment Time" hint="Pick a time." />
        <x-store.time-picker name="sg-fld-time-filled" label="Opening Hours" value="09:30" :step="15" min="08:00" max="18:00" />
        <x-store.time-picker name="sg-fld-time-error" label="Time With Error" value="23:45" error="We are closed at this time." />
        <x-store.time-picker name="sg-fld-time-disabled" label="Disabled Time" value="10:00" :disabled="true" />
        <x-store.time-picker name="sg-fld-time-readonly" label="Read-only Time" value="12:15" :readonly="true" />
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-fields-date-range-picker>
    <h3 class="heading-card">Date Range Picker</h3>
    <p class="text-sm text-text-muted">Start and end date linked: the end can not be earlier, presets fill both. Focus: the order message is a live alert.</p>
    <div class="specimens max-w-xl">
        <x-store.date-range-picker name="sg-fld-range" label="Delivery Window" />
        <x-store.date-range-picker name="sg-fld-range-filled" label="Report Period" start="2026-11-01" end="2026-11-30" min="2026-01-01" max="2026-12-31" />
        <x-store.date-range-picker name="sg-fld-range-reversed" label="Reversed Order" start="2026-11-30" end="2026-11-01" />
        <x-store.date-range-picker name="sg-fld-range-error" label="Range With Error" error="Pick a range inside the season." :presets="false" />
        <x-store.date-range-picker name="sg-fld-range-disabled" label="Disabled Range" :disabled="true" start="2026-11-01" end="2026-11-30" />
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-fields-country-select>
    <h3 class="heading-card">Country Select</h3>
    <p class="text-sm text-text-muted">A searchable country list in the page language, priority countries first. Focus: type to filter, arrows and Enter to choose.</p>
    <div class="specimens max-w-xl">
        <x-store.country-select name="sg-fld-country" label="Country" :countries="$sgCountries" selected="TR" :priority="['TR']" />
        <x-store.country-select name="sg-fld-country-empty" label="Country Not Chosen" :countries="$sgCountries" />
        <x-store.country-select name="sg-fld-country-error" label="Country With Error" :countries="$sgCountries" error="Choose a country." :required="true" />
        <x-store.country-select name="sg-fld-country-disabled" label="Disabled Country" :countries="$sgCountries" selected="DE" :disabled="true" />
        <x-store.country-select name="sg-fld-country-long" label="Long Name" :countries="$sgCountries" selected="IE" class="max-w-xs" />
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-fields-postal-code-field>
    <h3 class="heading-card">Postal Code Field</h3>
    <p class="text-sm text-text-muted">Mask, keyboard and pattern per country from config. Linked to a country field by name. Focus: the code is checked when the field is left.</p>
    <div class="specimens max-w-xl">
        <x-store.country-select name="sg-fld-link-country" label="Linked Country" :countries="$sgCountries" selected="TR" />
        <x-store.postal-code-field name="sg-fld-postal-linked" label="Postal Code (follows the country above)" source="sg-fld-link-country" country="TR" />
        <x-store.postal-code-field name="sg-fld-postal-nl" label="Netherlands" country="NL" value="1012 AB" />
        <x-store.postal-code-field name="sg-fld-postal-error" label="Postal Code With Error" country="DE" value="1011" error="Enter a valid postal code." />
        <x-store.postal-code-field name="sg-fld-postal-disabled" label="Disabled Postal Code" country="TR" value="34000" :disabled="true" />
        <x-store.postal-code-field name="sg-fld-postal-readonly" label="Read-only Postal Code" country="US" value="90210" :readonly="true" />
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-fields-form-stepper>
    <h3 class="heading-card">Form Stepper</h3>
    <p class="text-sm text-text-muted">A generic multi-step form: progress indicator, per-step checks, review and confirm, focus on the step heading. Distinct from the wizard step and the checkout stage.</p>
    <div class="specimens max-w-xl">
        <x-store.form-stepper label="Quote request steps" :steps="$sgSteps" x-on:submit.prevent>
            <section data-form-step="size" class="flex flex-col gap-4">
                <x-store.input-group name="sg-fld-fs-width" label="Width" suffix="cm" :required="true" />
                <x-store.input-group name="sg-fld-fs-height" label="Height" suffix="cm" :required="true" />
            </section>
            <section data-form-step="contact" class="flex flex-col gap-4">
                <x-store.field name="sg-fld-fs-name" label="Full Name" :required="true"><x-store.input name="sg-fld-fs-name" :required="true" /></x-store.field>
                <x-store.password-field name="sg-fld-fs-pass" label="Password" :meter="true" />
            </section>
            <section data-form-step="notes" class="flex flex-col gap-4">
                <x-store.input-group name="sg-fld-fs-note" label="Note" :maxlength="80" :counter="true" />
            </section>
        </x-store.form-stepper>
        <x-store.form-stepper label="Single step" :steps="$sgOneStep" :review="false" submit-label="Send" x-on:submit.prevent>
            <section data-form-step="only"><x-store.field name="sg-fld-fs-one" label="Message"><x-store.input name="sg-fld-fs-one" /></x-store.field></section>
        </x-store.form-stepper>
        <x-store.form-stepper label="Confirmed" :steps="$sgSteps" :confirmed="true" confirmed-text="Your request was sent. We will call you within one working day." />
    </div>
</div>
