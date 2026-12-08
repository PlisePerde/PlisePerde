@php
    $stateOptions = ['a' => 'Option A', 'b' => 'Option B'];
    $sampleErrors = ['email' => 'Enter a valid e-mail address', 'phone' => 'Enter a phone number'];
@endphp

<div class="flex flex-col gap-6" data-styleguide-forms>
    <h3 class="heading-card">Fields: every state</h3>
    <div class="specimens max-w-xl">
        <x-store.field name="st-default" label="Default" hint="Hint is one short sentence"><x-store.input name="st-default" hint="x" autocomplete="off" /></x-store.field>
        <x-store.field name="st-optional" label="Optional" optional><x-store.input name="st-optional" /></x-store.field>
        <x-store.field name="st-error" label="Error" error="Enter a valid value" required><x-store.input name="st-error" error="x" /></x-store.field>
        <x-store.field name="st-disabled" label="Disabled"><x-store.input name="st-disabled" value="Value" disabled /></x-store.field>
        <x-store.field name="st-readonly" label="Read only"><x-store.input name="st-readonly" value="Value" readonly /></x-store.field>
        <x-store.field name="st-select" label="Select"><x-store.select name="st-select" :options="$stateOptions" selected="a" /></x-store.field>
        <x-store.field name="st-area" label="Text area"><x-store.textarea name="st-area" rows="3" /></x-store.field>
        <x-store.field name="st-area-error" label="Text area with error" error="Write a message"><x-store.textarea name="st-area-error" error="x" rows="3">Value</x-store.textarea></x-store.field>
        <x-store.field name="st-area-disabled" label="Disabled text area"><x-store.textarea name="st-area-disabled" rows="3" disabled /></x-store.field>
        <x-store.field name="st-file" label="Native file input"><x-store.input name="st-file" type="file" class="text-sm" /></x-store.field>
        <x-store.checkbox name="st-c4" label="Checkbox with description" description="A second line explains the choice." />
        <x-store.checkbox name="st-c5" label="A choice that cannot be taken, with a value" :muted="true" disabled><x-slot:trailing><span class="tabular-nums text-sm">+150</span></x-slot:trailing></x-store.checkbox>
        <x-store.fieldset boxed legend="Boxed group" hint="Related fields under one question">
            <x-store.checkbox name="st-c1" value="1" label="Checkbox" />
            <x-store.radio name="st-r1" value="1" label="Radio" />
        </x-store.fieldset>
        <x-store.fieldset legend="Plain group" name="st-group" error="Choose one option">
            <x-store.radio name="st-r2" value="1" label="First" />
            <x-store.radio name="st-r2" value="2" label="Second" />
        </x-store.fieldset>
        <x-store.fieldset boxed tone="danger" gap="gap-3" legend="Danger boxed group" hint="Consent the customer has to give">
            <x-store.checkbox name="st-c2" value="1" label="I accept" />
        </x-store.fieldset>
        <x-store.fieldset legend="Hidden legend group" legend-hidden gap="gap-0">
            <x-store.radio name="st-r3" value="1" label="Only the options show" />
        </x-store.fieldset>
        <x-store.fieldset legend="Label role legend" legend-class="mono-label" gap="gap-2">
            <x-store.checkbox name="st-c3" value="1" label="Compact group" />
        </x-store.fieldset>
        <x-store.error-summary :messages="$sampleErrors" />
    </div>
</div>
