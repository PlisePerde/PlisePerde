@php
    $cityOptions = ['istanbul' => 'Istanbul', 'ankara' => 'Ankara', 'izmir' => 'Izmir', 'bursa' => 'Bursa', 'antalya' => 'Antalya'];
    $segments = ['list' => 'List', 'grid' => 'Grid', 'map' => 'Map'];
    $addresses = [
        ['value' => 'a1', 'label' => 'Moda Cd., Kadikoy, Istanbul', 'fields' => ['province' => 'Istanbul', 'district' => 'Kadikoy', 'street' => 'Moda Cd.', 'postal_code' => '34710']],
        ['value' => 'a2', 'label' => 'Bagdat Cd., Kadikoy, Istanbul', 'fields' => ['province' => 'Istanbul', 'district' => 'Kadikoy', 'street' => 'Bagdat Cd.', 'postal_code' => '34728']],
        ['value' => 'a3', 'label' => 'Ataturk Blv., Cankaya, Ankara', 'fields' => ['province' => 'Ankara', 'district' => 'Cankaya', 'street' => 'Ataturk Blv.', 'postal_code' => '06680']],
    ];
    $manySegments = ['a' => 'Pleated blinds', 'b' => 'Roller blinds', 'c' => 'Venetian blinds', 'd' => 'Curtains', 'e' => 'Accessories', 'f' => 'Fabric samples'];
    $filledAddress = ['province' => 'Ankara', 'district' => 'Cankaya', 'street' => 'Ataturk Blv.', 'postal_code' => '06680'];
    $addressErrors = ['postal_code' => 'Enter a valid postal code'];
    $uploads = [
        ['name' => 'living-room-window.jpg', 'size' => '1.2 MB'],
        ['name' => 'measurements-with-a-very-long-file-name-that-has-to-be-cut-at-the-end-of-the-line.pdf', 'size' => '340 KB', 'progress' => 45],
        ['name' => 'invoice.pdf', 'size' => '90 KB', 'progress' => 100],
        ['name' => 'scan.tiff', 'size' => '12 MB', 'error' => 'scan.tiff is not an accepted type.'],
    ];
@endphp

<div class="flex flex-col gap-6" data-styleguide-controls>
    <section class="flex flex-col gap-6" data-styleguide-switch>
        <h3 class="heading-card">Switch</h3>
        <p class="text-sm text-gray-600">A native checkbox with the switch role: on, off, hint, error, disabled (both positions) and a long label.</p>
        <div class="specimens max-w-xl">
            <x-store.switch name="sw-off" label="E-mail me about my order" />
            <x-store.switch name="sw-on" label="Text message updates" checked hint="Sent only when the status changes" />
            <x-store.switch name="sw-error" label="Accept the terms of service" error="Turn this on to continue" />
            <x-store.switch name="sw-disabled-off" label="Disabled, off" disabled />
            <x-store.switch name="sw-disabled-on" label="Disabled, on" checked disabled />
            <x-store.switch name="sw-long" label="Keep my measurements and fabric choices on this device so I can return to this blind later and order it without typing everything again" checked />
        </div>
    </section>

    <section class="flex flex-col gap-6" data-styleguide-slider>
        <h3 class="heading-card">Slider</h3>
        <p class="text-sm text-gray-600">One value on a line: default, with ticks and unit, hint, error, disabled.</p>
        <div class="specimens max-w-xl">
            <x-store.slider name="sl-default" label="Fabric opacity" :min="0" :max="100" :step="10" :value="40" unit="%" />
            <x-store.slider name="sl-ticks" label="Pleat width" :min="20" :max="40" :step="5" :value="25" unit="mm" :ticks="[20, 25, 30, 35, 40]" hint="Narrow pleats fold smaller" />
            <x-store.slider name="sl-error" label="Light level" :min="0" :max="10" :value="9" error="Pick a level of 8 or lower" />
            <x-store.slider name="sl-disabled" label="Disabled" :min="0" :max="10" :value="3" disabled />
        </div>
    </section>

    <section class="flex flex-col gap-6" data-styleguide-price-range>
        <h3 class="heading-card">Price range</h3>
        <p class="text-sm text-gray-600">Two native ranges and two number fields on the same pair of values: default, narrowed, hint, error, disabled.</p>
        <div class="specimens max-w-xl">
            <x-store.price-range name="pr-default" label="Price" :min="0" :max="500000" :step="5000" :low="50000" :high="300000" />
            <x-store.price-range name="pr-narrow" label="Price with a hint" :min="10000" :max="100000" :step="1000" hint="Prices include VAT" />
            <x-store.price-range name="pr-error" label="Price with an error" :min="0" :max="500000" :step="5000" :low="0" :high="500000" error="Choose a narrower range" />
            <x-store.price-range name="pr-disabled" label="Disabled" :min="0" :max="500000" :step="5000" :low="100000" :high="200000" disabled />
        </div>
    </section>

    <section class="flex flex-col gap-6" data-styleguide-number-stepper>
        <h3 class="heading-card">Number stepper</h3>
        <p class="text-sm text-gray-600">The general plus and minus field. The product quantity keeps its own server-driven x-store.quantity (see Commerce); this one is for any other bounded number.</p>
        <div class="specimens max-w-xl">
            <x-store.number-stepper name="ns-default" label="Number of panels" :value="2" :min="1" :max="10" />
            <x-store.number-stepper name="ns-unit" label="Hem allowance" :value="2.5" :min="0" :max="10" :step="0.5" unit="cm" hint="Steps of half a centimetre" />
            <x-store.number-stepper name="ns-min" label="At the minimum" :value="1" :min="1" :max="10" />
            <x-store.number-stepper name="ns-max" label="At the maximum" :value="10" :min="1" :max="10" />
            <x-store.number-stepper name="ns-error" label="With an error" :value="0" :min="1" error="Enter at least 1" />
            <x-store.number-stepper name="ns-disabled" label="Disabled" :value="4" disabled />
        </div>
    </section>

    <section class="flex flex-col gap-6" data-styleguide-date-picker>
        <h3 class="heading-card">Date picker</h3>
        <p class="text-sm text-gray-600">The phone's own date picker in the shop's field chrome: default, range hint, preset value, optional, error, disabled.</p>
        <div class="specimens max-w-xl">
            <x-store.date-picker name="dp-default" label="Delivery date" />
            <x-store.date-picker name="dp-range" label="Appointment date" min="2026-12-10" max="2027-01-31" />
            <x-store.date-picker name="dp-value" label="With a value" value="2026-12-24" hint="Weekends are delivered later" />
            <x-store.date-picker name="dp-optional" label="Preferred date" optional />
            <x-store.date-picker name="dp-error" label="With an error" required error="Choose a date in the future" />
            <x-store.date-picker name="dp-disabled" label="Disabled" value="2026-12-24" disabled />
        </div>
    </section>

    <section class="flex flex-col gap-6" data-styleguide-file-uploader>
        <h3 class="heading-card">File uploader</h3>
        <p class="text-sm text-gray-600">Drop zone over a native input: empty, with chosen files (done, in progress, rejected, a long name), error and disabled.</p>
        <div class="specimens max-w-xl">
            <x-store.file-uploader name="fu-empty" label="Photo of the window" :accept="['.jpg', '.png']" />
            <x-store.file-uploader name="fu-many" label="Attachments" :accept="['.jpg', '.png', '.pdf']" :max-files="5" :max-bytes="10485760" :files="$uploads" hint="Photos and plans help us measure" />
            <x-store.file-uploader name="fu-error" label="With an error" required :accept="['.pdf']" error="Add at least one file" />
            <x-store.file-uploader name="fu-disabled" label="Disabled" :accept="['.pdf']" disabled />
        </div>
    </section>

    <section class="flex flex-col gap-6" data-styleguide-content-switcher>
        <h3 class="heading-card">Content switcher</h3>
        <p class="text-sm text-gray-600">A segmented control on native radios: arrow keys move and select, one Tab stop. Default, hint, error, disabled and a narrow row that scrolls.</p>
        <div class="specimens max-w-xl">
            <x-store.content-switcher name="cs-default" label="Listing view" :options="$segments" selected="grid" />
            <x-store.content-switcher name="cs-hint" label="With a hint" :options="$segments" hint="Remembered on this device" />
            <x-store.content-switcher name="cs-error" label="With an error" :options="$segments" error="Pick a view" />
            <x-store.content-switcher name="cs-disabled" label="Disabled" :options="$segments" selected="list" disabled />
            <x-store.content-switcher name="cs-many" label="Many segments" :options="$manySegments" selected="a" class="max-w-xs" />
        </div>
    </section>

    <section class="flex flex-col gap-6" data-styleguide-combobox>
        <h3 class="heading-card">Combobox</h3>
        <p class="text-sm text-gray-600">Type to filter, arrows to move, Enter to choose, Escape to close. Empty, with a selection, searching a remote list, hint, error and disabled. Type "zzz" for the no-results state.</p>
        <div class="specimens max-w-xl">
            <x-store.combobox name="cb-empty" label="City" :options="$cityOptions" placeholder="Start typing" />
            <x-store.combobox name="cb-selected" label="With a selection" :options="$cityOptions" selected="ankara" hint="Clear the text to choose again" />
            <x-store.combobox name="cb-remote" label="Remote list" :options="[]" remote loading hint="The list arrives through the store-combobox-options event" />
            <x-store.combobox name="cb-error" label="With an error" :options="$cityOptions" required error="Choose a city" />
            <x-store.combobox name="cb-disabled" label="Disabled" :options="$cityOptions" selected="izmir" disabled />
        </div>
    </section>

    <section class="flex flex-col gap-6" data-styleguide-address-autocomplete>
        <h3 class="heading-card">Address autocomplete</h3>
        <p class="text-sm text-gray-600">Suggestions come from a prop, no outside service. Try "kadi". Choosing one fills the four fields; they stay editable.</p>
        <div class="specimens max-w-xl">
            <x-store.address-autocomplete prefix="home_" :suggestions="$addresses" />
            <x-store.address-autocomplete name="address_filled" prefix="filled_" :suggestions="$addresses" :values="$filledAddress" :field-errors="$addressErrors" />
            <x-store.address-autocomplete name="address_disabled" prefix="off_" :suggestions="$addresses" disabled />
        </div>
    </section>
</div>
