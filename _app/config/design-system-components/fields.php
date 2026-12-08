<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Design system registry: field components
|--------------------------------------------------------------------------
|
| Entries of the field group, same shape as the entries in config/design-system.php. Every component file of the group is
| listed here; the styleguide tab "Fields" shows each of them in all its states.
|
*/

return [
    'button-group' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Actions',
        'anatomy' => ['group container', 'attached buttons', 'hidden value input (toggle mode)'],
        'use_when' => 'A small set of related actions that belong together (print, download, share), or a segmented choice of two to five options such as a view mode.',
        'avoid_when' => 'A choice that is part of a form with many options (use radio or select), or navigation between pages (use tabs).',
        'a11y' => 'role=group with an accessible name; in toggle mode every button is a native button with aria-pressed, disabled options stay in the tab order rules of a native button, 44px targets, pressed state is also drawn as a filled button, forced-colors adds an outline.',
        'related' => ['button', 'toggle-button', 'tag-group'],
    ],
    'split-button' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Actions',
        'anatomy' => ['main action', 'chevron trigger', 'menu', 'menu items'],
        'use_when' => 'One action is the usual choice and a few related actions should stay close, for example add to cart with a quote request.',
        'avoid_when' => 'More than about six secondary actions or actions that change the page structure (use a dialog or a page).',
        'a11y' => 'APG menu button: the trigger has aria-haspopup=menu, aria-expanded and aria-controls, the menu is role=menu with role=menuitem items, Arrow Up and Down, Home, End and type-ahead move, Escape closes and returns the focus, Tab closes.',
        'related' => ['button', 'popover', 'icon-button'],
    ],
    'toggle-button' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Actions',
        'anatomy' => ['button', 'off icon', 'on icon', 'state word', 'hidden value input'],
        'use_when' => 'A setting or a mark that is on or off and changes at once, such as favourite or compare, and that needs the look of a button.',
        'avoid_when' => 'A setting in a form that is saved later (use switch or checkbox), or an action that only fires once.',
        'a11y' => 'Native button with aria-pressed; the accessible name never changes between states, the state word and icon are aria-hidden duplicates of aria-pressed.',
        'related' => ['switch', 'button-group', 'compare-toggle'],
    ],
    'password-field' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Forms',
        'anatomy' => ['label', 'input', 'show toggle', 'Caps Lock hint', 'strength meter', 'hint', 'error'],
        'use_when' => 'Any password entry: sign in (current-password) or sign up and change (new-password with the optional strength meter).',
        'avoid_when' => 'Codes and PINs (use otp-field) or any secret that must never be shown on screen.',
        'a11y' => 'The eye button is a toggle with aria-pressed and a constant name, its change and the strength level are announced in a polite status region; the meter is a native progress with aria-valuetext and a visible text level; correct autocomplete values for password managers.',
        'related' => ['field', 'input', 'progress-bar'],
    ],
    'otp-field' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Forms',
        'anatomy' => ['label', 'digit boxes', 'hidden joined value', 'resend slot', 'hint', 'error'],
        'use_when' => 'A short numeric code sent by SMS, e-mail or an authenticator app.',
        'avoid_when' => 'Codes with letters, or codes longer than about eight characters (use a single input).',
        'a11y' => 'A labelled role=group of single inputs, each with a numbered accessible name, numeric keyboard, autocomplete=one-time-code on the first box, Backspace and arrow keys move between boxes, a pasted code is split, completion is announced politely.',
        'related' => ['field', 'input', 'inline-loading'],
    ],
    'input-group' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Forms',
        'anatomy' => ['label', 'prefix', 'leading icon', 'input', 'clear button', 'suffix', 'trailing icon', 'counter', 'hint', 'error'],
        'use_when' => 'A text field that needs a unit, a fixed prefix, an icon, an input mask (phone, IBAN, card last four, date), a character limit counter or a clear button.',
        'avoid_when' => 'Plain text fields (use input) or amounts of money (use currency-input).',
        'a11y' => 'One label for the input, decorations are aria-hidden or named buttons, the focus outline surrounds the whole group, the counter is visual only and a separate polite status speaks only near the limit, masks never block pasting.',
        'related' => ['input', 'field', 'currency-input', 'phone-input'],
    ],
    'multi-select' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Forms',
        'anatomy' => ['label', 'selected tags', 'search input', 'listbox', 'counter', 'select all', 'hint', 'error'],
        'use_when' => 'Choosing several values from a list that is too long for checkboxes, with search, such as wood types or regions.',
        'avoid_when' => 'Fewer than about six options (use checkboxes) or a single choice (use combobox or select).',
        'a11y' => 'APG combobox with an aria-multiselectable listbox, aria-activedescendant, selected options have aria-selected, tags have named remove buttons, Backspace removes the last tag, additions, removals, the maximum and no-results are announced in a polite status.',
        'related' => ['combobox', 'tag', 'checkbox', 'tag-group'],
    ],
    'currency-input' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Forms',
        'anatomy' => ['label', 'amount input', 'unit', 'hidden minor units input', 'hint', 'error'],
        'use_when' => 'An amount of money that is saved as integer minor units, such as a price or a deposit.',
        'avoid_when' => 'Quantities and measures (use number-stepper or dimension-input) or showing a price (use price).',
        'a11y' => 'Decimal keyboard, the unit is linked with aria-describedby, the range hint is readable text, an amount moved into min and max is announced politely.',
        'related' => ['input-group', 'price', 'number-stepper', 'field'],
    ],
    'time-picker' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Forms',
        'anatomy' => ['group legend', 'hour select', 'minute select', 'hidden value', 'hint', 'error'],
        'use_when' => 'A time of day on the 24-hour shop clock, such as an appointment or a delivery slot, with a step and an allowed span.',
        'avoid_when' => 'A date (use date-picker) or a duration (use number-stepper).',
        'a11y' => 'Native selects with visible labels in a fieldset with a legend, times outside the span are disabled, read-only locks both selects, the legend carries the error.',
        'related' => ['date-picker', 'select', 'fieldset'],
    ],
    'date-range-picker' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Forms',
        'anatomy' => ['legend', 'start date', 'end date', 'presets', 'order message', 'hint', 'error'],
        'use_when' => 'A period with a start and an end, for reports, deliveries or availability.',
        'avoid_when' => 'A single date (use date-picker) or a period of fixed length (use select).',
        'a11y' => 'Two native date inputs in a fieldset, each bounds the other with min and max, an end before the start marks both fields aria-invalid and a role=alert message says so, presets are named buttons and announce the range they set.',
        'related' => ['date-picker', 'fieldset', 'button'],
    ],
    'country-select' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Forms',
        'anatomy' => ['label', 'combobox', 'country list', 'hint', 'error'],
        'use_when' => 'Choosing a country in an address, contact or shipping form.',
        'avoid_when' => 'A list of fewer than five countries (use radios) or a region within a country (use region-selector).',
        'a11y' => 'Built on the combobox: role=combobox with a listbox, names come in the page language, priority countries come first, results are announced politely.',
        'related' => ['combobox', 'postal-code-field', 'region-selector', 'phone-input'],
    ],
    'postal-code-field' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Forms',
        'anatomy' => ['label', 'masked input', 'example hint', 'client message', 'error'],
        'use_when' => 'A postal code that must fit the format of a chosen country, next to a country select.',
        'avoid_when' => 'Free address lines, or checkout forms that already validate on the server (the checkout is not rewired by this component).',
        'a11y' => 'autocomplete=postal-code, the keyboard follows the country (numeric for Turkey), the example is linked with aria-describedby, a code that does not fit is a role=alert message and aria-invalid when the field is left.',
        'related' => ['country-select', 'input', 'address-autocomplete'],
    ],
    'form-stepper' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Forms',
        'anatomy' => ['progress indicator', 'step heading', 'step panels', 'problem summary', 'review', 'back button', 'next button', 'submit button', 'confirmation'],
        'use_when' => 'A long form that is easier in steps, such as a quote request, with a check per step and a review before sending.',
        'avoid_when' => 'The checkout (use checkout-stage), the product configurator (use wizard-step) or forms with fewer than three fields.',
        'a11y' => 'The step heading takes the focus on every change, the current step is aria-current in the progress indicator, a failed check shows a role=alert summary and focuses the first invalid field, step changes and sending are announced in a polite status, a double submit is prevented.',
        'related' => ['progress-indicator', 'wizard-step', 'checkout-stage', 'error-summary', 'button'],
    ],
];
