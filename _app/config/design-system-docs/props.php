<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Prop and slot descriptions of the registry entries (spec 064, gate G1)
|--------------------------------------------------------------------------
|
| Names and defaults come from the Blade files (ComponentProps); this file only says what each one does.
|
*/

return [
    'accordion' => [
        'props' => [
            'items' => 'Rows of key, title, content and open.',
            'id' => 'Prefix of every panel id.',
            'multiple' => 'Lets several panels stay open.',
            'level' => 'Heading element level; the look does not change.',
            'label' => 'Accessible name of the group.',
        ],
    ],
    'added-to-cart-confirmation' => [
        'props' => [
            'state' => 'success or error.',
            'name' => 'Product name.',
            'variantSummary' => 'Chosen options.',
            'quantity' => 'Count.',
            'subtotal' => 'Basket subtotal.',
            'cartUrl' => 'Cart address.',
            'checkoutUrl' => 'Checkout address.',
            'continueUrl' => 'Keep shopping address.',
            'continueAction' => 'Alpine expression of keep shopping.',
            'retryAction' => 'Livewire method that retries.',
            'retryUrl' => 'Address that retries.',
            'image' => 'Picture data.',
            'announce' => 'Wraps in a live region.',
        ],
    ],
    'address-autocomplete' => [
        'props' => [
            'name' => 'Field name.',
            'label' => 'Visible or accessible name, already translated.',
            'suggestions' => 'Address rows.',
            'values' => 'Initial field values.',
            'fieldErrors' => 'Errors keyed by field.',
            'prefix' => 'Prefix of the filled fields.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'remote' => 'Suggestions come from the server.',
            'fields' => 'Draws the four address fields.',
        ],
    ],
    'alert' => [
        'props' => [
            'variant' => 'info, success, warning or danger.',
        ],
        'slots' => [
            'default' => 'Message.',
        ],
    ],
    'analytics-event' => [
        'props' => [
            'event' => 'Event payload.',
        ],
    ],
    'announcement-bar' => [
        'props' => [
            'left' => 'Message lines.',
            'href' => 'Link of the message.',
            'phone' => 'Telephone shown.',
            'phoneE164' => 'Telephone to dial.',
            'dismissible' => 'Offers closing.',
        ],
    ],
    'app-bar' => [
        'props' => [
            'title' => 'Title shown.',
            'backUrl' => 'Back address.',
            'homeUrl' => 'Home address.',
            'cartCount' => 'Lines in the cart, shown on the cart link.',
            'shareable' => 'Offers share.',
        ],
        'slots' => [
            'default' => 'Extra control.',
        ],
    ],
    'apple-meta' => [
        'props' => [
            'title' => 'Installed app name.',
        ],
    ],
    'applied-filters' => [
        'props' => [
            'filters' => 'Active filters with label and url or key.',
            'clearUrl' => 'Address that clears all.',
            'removeAction' => 'Livewire method that removes one.',
            'clearAction' => 'Livewire method that clears all.',
        ],
    ],
    'article-card' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'excerpt' => 'Short text of the article.',
            'image' => 'Picture data.',
            'alt' => 'Text alternative of the picture.',
            'category' => 'Category line.',
            'author' => 'Author name.',
            'date' => 'Publication date.',
            'minutes' => 'Reading time.',
            'href' => 'Address the element links to.',
            'level' => 'Heading element level; the look does not change.',
            'dateStyle' => 'long or short date.',
            'sizes' => 'Responsive image sizes attribute.',
            'framed' => 'Draws its own border; off inside a line grid.',
        ],
    ],
    'async-region' => [
        'props' => [
            'state' => 'loading, ready or error.',
            'label' => 'Name of the region.',
            'initAction' => 'Livewire method that loads it.',
            'retryAction' => 'Livewire method that retries.',
            'retrying' => 'Retry in progress.',
            'reportUrl' => 'Address to report the failure.',
            'lines' => 'Placeholder lines.',
        ],
        'slots' => [
            'default' => 'Loaded content.',
            'placeholder' => 'Own placeholder.',
        ],
    ],
    'audio-player' => [
        'props' => [
            'src' => 'Audio address.',
            'title' => 'Name of the recording.',
            'transcript' => 'Text of the recording.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
        ],
    ],
    'author-box' => [
        'props' => [
            'name' => 'Author name.',
            'role' => 'Role of the author.',
            'bio' => 'Short biography.',
            'avatar' => 'Picture address.',
            'href' => 'Address the element links to.',
            'links' => 'Profile links.',
        ],
    ],
    'avatar' => [
        'props' => [
            'name' => 'Person or account name.',
            'src' => 'Picture address.',
            'size' => 'sm, md or lg.',
            'status' => 'online, away or offline.',
            'overflow' => 'Counts hidden people as +N.',
        ],
    ],
    'avatar-group' => [
        'props' => [
            'people' => 'Rows with name and picture.',
            'label' => 'Name of the group.',
            'max' => 'Avatars shown.',
            'size' => 'Avatar size.',
        ],
    ],
    'back-to-top' => [
        'props' => [
            'target' => 'Selector that takes focus after scrolling.',
        ],
    ],
    'badge' => [
        'props' => [
            'variant' => 'new, sale, cart-discount, made-to-measure or sold-out.',
        ],
        'slots' => [
            'default' => 'Badge text.',
        ],
    ],
    'blind-preview' => [
        'props' => [
            'widthMm' => 'Width in millimetres.',
            'heightMm' => 'Height in millimetres.',
            'fabric' => 'Fabric colour.',
            'profile' => 'Profile colour.',
            'framed' => 'Draws the window frame around the blind; on by default.',
        ],
    ],
    'blockquote' => [
        'props' => [
            'author' => 'Who said it.',
            'source' => 'Work it comes from.',
            'url' => 'Address of the source.',
            'variant' => 'plain or marked.',
        ],
        'slots' => [
            'default' => 'Quoted text.',
        ],
    ],
    'blog-tools' => [
        'props' => [
            'action' => 'Search address.',
            'name' => 'Query name.',
            'search' => 'Searched text.',
            'topics' => 'Topic links.',
            'filtered' => 'A topic is chosen.',
        ],
    ],
    'bottom-bar' => [
        'props' => [
            'label' => 'Accessible name of the bar.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
            'hideAtLg' => 'Hides the bar from the large breakpoint.',
        ],
        'slots' => [
            'default' => 'Price or status.',
            'actions' => 'Buttons of the bar.',
        ],
    ],
    'bottom-sheet' => [
        'props' => [
            'name' => 'Sheet name used by open events.',
            'title' => 'Sheet heading.',
            'side' => 'Ignored; removed in the next major version.',
        ],
        'slots' => [
            'default' => 'Sheet body.',
        ],
    ],
    'brand-mark' => [
        'props' => [
            'logo' => 'Logo address from the settings.',
        ],
    ],
    'breadcrumb' => [
        'props' => [
            'items' => 'Trail rows of label and url.',
            'schema' => 'Prints BreadcrumbList data.',
        ],
    ],
    'button' => [
        'props' => [
            'variant' => 'primary, secondary, dark, ghost, danger, link or ghost-inverse.',
            'size' => 'sm and md are 44px, lg 48px for buy and finish payment.',
            'href' => 'Address the element links to.',
            'type' => 'Button type.',
            'loading' => 'Busy state: aria-busy and no second press.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
        ],
        'slots' => [
            'default' => 'Button text.',
        ],
    ],
    'button-group' => [
        'props' => [
            'label' => 'Visible or accessible name, already translated.',
            'options' => 'Segment options; without them the slot holds buttons.',
            'mode' => 'actions or segmented toggle.',
            'selected' => 'Chosen values.',
            'name' => 'Name of the hidden value field.',
            'size' => 'Button size.',
        ],
        'slots' => [
            'default' => 'Buttons of the group.',
        ],
    ],
    'campaign-area' => [
        'props' => [
            'campaign' => 'Home campaign data.',
            'level' => 'Heading element level of the campaign title.',
        ],
    ],
    'card' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'eyebrow' => 'Line above the title.',
            'meta' => 'Meta rows.',
            'href' => 'Address the element links to.',
            'level' => 'Heading element level; the look does not change.',
            'variant' => 'outlined, muted or elevated by line.',
            'layout' => 'vertical or horizontal.',
            'tag' => 'Root element.',
            'selected' => 'Marks the chosen card.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
        'slots' => [
            'default' => 'Body.',
            'media' => 'Picture area.',
            'footer' => 'Actions.',
        ],
    ],
    'card-group' => [
        'props' => [
            'columns' => 'One to four columns.',
            'layout' => 'grid or list.',
            'tag' => 'Root element, ul with li cards.',
            'gap' => 'Spacing role.',
        ],
        'slots' => [
            'default' => 'Cards.',
        ],
    ],
    'career-card' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'department' => 'Department of the position.',
            'location' => 'Place of work.',
            'type' => 'Working time.',
            'postedAt' => 'Posting date.',
            'summary' => 'Short description.',
            'href' => 'Address the element links to.',
            'closed' => 'Marks the position closed and removes the action.',
            'level' => 'Heading element level; the look does not change.',
        ],
    ],
    'career-list' => [
        'props' => [
            'jobs' => 'Job rows.',
            'title' => 'Heading text, already translated.',
            'filterable' => 'Offers department chips when there is more than one.',
            'level' => 'Heading element level; the look does not change.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
    ],
    'carousel' => [
        'props' => [
            'label' => 'Name of the strip.',
            'slides' => 'Slide data.',
            'count' => 'Number of slides given in the slot.',
            'autoplay' => 'Moves by itself unless motion is reduced.',
            'interval' => 'Milliseconds between slides.',
            'dots' => 'Draws the position dots.',
        ],
        'slots' => [
            'default' => 'Own slides.',
        ],
    ],
    'cart-line' => [
        'props' => [
            'variant' => 'full, compact or summary.',
            'name' => 'Product name.',
            'href' => 'Product address.',
            'picture' => 'Picture data; false draws the empty frame.',
            'meta' => 'Measure and fact lines.',
            'choices' => 'Chosen option rows.',
            'unitPrice' => 'Unit amount.',
            'total' => 'Line total.',
            'issues' => 'Problems of the line as message or message, url, label.',
        ],
        'slots' => [
            'notice' => 'Notice under the line.',
            'quantity' => 'Quantity control.',
            'actions' => 'Line actions.',
        ],
    ],
    'cart-removed' => [
        'props' => [
            'name' => 'Removed product.',
            'action' => 'Livewire method that brings it back.',
        ],
    ],
    'case-study-card' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'client' => 'Client name.',
            'challenge' => 'What had to be solved.',
            'result' => 'What came out of it.',
            'metrics' => 'Up to three figures with label and value.',
            'image' => 'Picture address.',
            'alt' => 'Text alternative of the picture.',
            'href' => 'Address the element links to.',
            'level' => 'Heading element level; the look does not change.',
        ],
    ],
    'category-card' => [
        'props' => [
            'name' => 'Category name.',
            'url' => 'Category address.',
            'number' => 'Section number.',
            'image' => 'Picture data.',
            'overlay' => 'Draws the tall picture with the name on a dark band at its foot.',
            'description' => 'Short text under the name of an overlay tile; folded away where a pointer exists.',
        ],
    ],
    'category-sheet' => [
        'props' => [
            'name' => 'Sheet name.',
            'categories' => 'Category rows.',
        ],
    ],
    'certificates' => [
        'props' => [
            'certificates' => 'Certificate documents.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
            'bare' => 'Leaves out the labelled heading link, for a place that already names the section.',
        ],
    ],
    'checkbox' => [
        'props' => [
            'name' => 'Field name.',
            'label' => 'Label text.',
            'value' => 'Submitted value.',
            'id' => 'Control id.',
            'count' => 'Result count beside the label.',
            'description' => 'Second line under the label.',
            'muted' => 'Greys the label.',
            'align' => 'Kept for older callers.',
            'indeterminate' => 'Mixed state.',
            'selectAll' => 'Marks the select all box.',
            'selectChild' => 'Marks a box of the group.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'invalid' => 'Marks invalid without its own message.',
            'hideLabel' => 'Keeps the label for assistive technology.',
        ],
        'slots' => [
            'trailing' => 'Content at the end of the row.',
        ],
    ],
    'checkout-stage' => [
        'props' => [
            'number' => 'Stage number.',
            'title' => 'Stage heading.',
            'open' => 'Stage is current.',
            'done' => 'Stage is finished.',
            'summary' => 'Lines of what was chosen.',
            'continueLabel' => 'Text of the continue button.',
        ],
        'slots' => [
            'default' => 'Stage fields.',
        ],
    ],
    'chip' => [
        'props' => [
            'href' => 'Address the element links to.',
            'selected' => 'Marks the current choice.',
            'removable' => 'Draws the remove mark; the whole chip removes.',
            'removeLabel' => 'Spoken name of the removal.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
        ],
        'slots' => [
            'default' => 'Chip text.',
        ],
    ],
    'columns' => [
        'props' => [
            'count' => 'Two to four columns.',
            'layout' => 'equal or sidebar.',
            'gap' => 'Spacing role.',
        ],
        'slots' => [
            'default' => 'Columns.',
        ],
    ],
    'combobox' => [
        'props' => [
            'name' => 'Field name and id.',
            'label' => 'Visible or accessible name, already translated.',
            'options' => 'Value and label pairs.',
            'selected' => 'Chosen value.',
            'text' => 'Typed text.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'required' => 'Marks the field as required.',
            'optional' => 'Writes the optional mark beside the label.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'placeholder' => 'Example text.',
            'remote' => 'Options come from the server.',
            'loading' => 'Shows the busy state.',
            'bare' => 'Draws without field chrome.',
            'alpine' => 'Alpine component name.',
        ],
    ],
    'compare-bar' => [
        'props' => [
            'url' => 'Address of the comparison page.',
            'max' => 'Most products.',
        ],
    ],
    'compare-table' => [
        'props' => [
            'products' => 'Compared products.',
            'rows' => 'Feature rows.',
            'removable' => 'Offers removal per product.',
        ],
    ],
    'compare-toggle' => [
        'props' => [
            'id' => 'Public id of the product.',
            'name' => 'Product name.',
            'url' => 'Product address.',
            'max' => 'Most products.',
            'iconOnly' => 'A square mark without words, for the tools over a card picture.',
            'large' => 'With iconOnly, the 44 px outlined button of the product page, the size of the favourite and share buttons.',
        ],
    ],
    'contact-card' => [
        'props' => [
            'card' => 'Contact channel data.',
        ],
    ],
    'content-blocks' => [
        'props' => [
            'blocks' => 'Content blocks.',
            'anchored' => 'Puts an id on every heading, the same ids the table of contents lists (HeadingAnchors).',
        ],
    ],
    'content-switcher' => [
        'props' => [
            'name' => 'Radio group name.',
            'label' => 'Visible or accessible name, already translated.',
            'options' => 'Value and label pairs.',
            'selected' => 'Chosen value.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
        ],
    ],
    'cookie-actions' => [
        'props' => [
            'form' => 'Id of the preference form the save button submits.',
        ],
    ],
    'cookie-register' => [
        'props' => [
            'cookies' => 'Cookie rows.',
            'storage' => 'Storage rows.',
            'durations' => 'Duration label service.',
            'folded' => 'Folds each table, as in the dialog.',
        ],
    ],
    'cookie-table' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'folded' => 'Draws a closed disclosure instead of a section.',
        ],
        'slots' => [
            'default' => 'The table.',
        ],
    ],
    'counter-badge' => [
        'props' => [
            'count' => 'Number.',
            'max' => 'Above it reads max+.',
            'label' => 'Spoken name.',
            'position' => 'inline or corner.',
            'tone' => 'Colour role.',
            'dot' => 'Draws a dot without a number.',
            'hideZero' => 'Hides at zero.',
            'live' => 'Announces changes.',
        ],
    ],
    'country-select' => [
        'props' => [
            'name' => 'Field name.',
            'label' => 'Visible or accessible name, already translated.',
            'selected' => 'Chosen country code.',
            'countries' => 'Own country list.',
            'priority' => 'Codes listed first.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'required' => 'Marks the field as required.',
            'optional' => 'Writes the optional mark beside the label.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
        ],
    ],
    'coupon-field' => [
        'props' => [
            'state' => 'idle, applying, applied or invalid.',
            'code' => 'Applied code.',
            'error' => 'Reason of the refusal.',
            'name' => 'Field name.',
            'message' => 'Success sentence.',
            'model' => 'Livewire property of the code.',
            'submit' => 'Livewire method of its own form.',
            'apply' => 'Livewire method inside a form.',
            'remove' => 'Livewire method that removes the code.',
            'collapsed' => 'Folds the field behind one line.',
        ],
    ],
    'cta-band' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'text' => 'One sentence under the heading.',
            'primary' => 'Main action as label and href.',
            'secondary' => 'Second action as label and href.',
            'variant' => 'default, muted, dark or accent band.',
            'level' => 'Heading element level; the look does not change.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
    ],
    'currency-input' => [
        'props' => [
            'name' => 'Name of the minor unit value.',
            'label' => 'Visible or accessible name, already translated.',
            'minor' => 'Initial amount in minor units.',
            'currency' => 'Currency code.',
            'min' => 'Smallest amount.',
            'max' => 'Largest amount.',
            'placeholder' => 'Example text.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'required' => 'Marks the field as required.',
            'optional' => 'Writes the optional mark beside the label.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'readonly' => 'Shows the value without letting it change.',
        ],
    ],
    'data-table' => [
        'props' => [
            'caption' => 'Table name.',
            'columns' => 'Key and heading pairs.',
            'rows' => 'Row data.',
            'numeric' => 'Columns aligned to the end.',
            'tabular' => 'Columns with figures of one width.',
            'empty' => 'Mark of an empty cell.',
            'emptyMessage' => 'Sentence of an empty table.',
            'sticky' => 'The row headers stay put while the table scrolls sideways.',
            'hideCaption' => 'Keeps the caption for assistive technology only.',
            'selectable' => 'One radio per row; every row then needs an id.',
            'name' => 'Radio name.',
            'selected' => 'Chosen row.',
        ],
    ],
    'date-picker' => [
        'props' => [
            'name' => 'Field name and id.',
            'label' => 'Visible or accessible name, already translated.',
            'value' => 'Current value.',
            'min' => 'Earliest date.',
            'max' => 'Latest date.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'required' => 'Marks the field as required.',
            'optional' => 'Writes the optional mark beside the label.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
        ],
    ],
    'date-range-picker' => [
        'props' => [
            'name' => 'Field name prefix.',
            'label' => 'Visible or accessible name, already translated.',
            'start' => 'Start date.',
            'end' => 'End date.',
            'min' => 'Earliest date.',
            'max' => 'Latest date.',
            'presets' => 'Offers preset ranges.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'required' => 'Marks the field as required.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
        ],
    ],
    'delivery-estimate' => [
        'props' => [
            'minDays' => 'Shortest carrier days.',
            'maxDays' => 'Longest carrier days.',
            'productionDays' => 'Working days of production.',
            'delayDays' => 'Extra days of delay.',
            'from' => 'Day the count starts.',
            'earliest' => 'Ready first date.',
            'latest' => 'Ready last date.',
            'dateText' => 'Ready wording of the window, used instead of the two long dates.',
            'live' => 'Announces the estimate politely; off inside a region that already speaks.',
        ],
    ],
    'dialog' => [
        'props' => [
            'name' => 'Name used by open and close events.',
            'title' => 'Heading.',
            'variant' => 'modal, sheet, drawer-left, drawer-right or sheet-drawer (a bottom sheet on a phone, a drawer on a wide screen).',
            'size' => 'sm, md, lg or xl.',
            'close' => 'Livewire action that closes the dialog; with it the server owns the open state and prints the dialog only while it is open.',
            'heading' => 'Whether the title is a real heading (true, the default); false prints it as a paragraph where the page already has its own heading.',
        ],
        'slots' => [
            'default' => 'Body.',
            'footer' => 'Actions kept in reach at the bottom of the panel.',
        ],
    ],
    'dimension-input' => [
        'props' => [
            'name' => 'Field name and id.',
            'label' => 'Label.',
            'min' => 'Smallest value.',
            'max' => 'Largest value.',
            'unit' => 'Unit.',
            'value' => 'Initial value.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'model' => 'Livewire property.',
            'debounceMs' => 'Update delay.',
            'required' => 'Marks the field as required.',
            'optional' => 'Writes the optional mark beside the label.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'hideLabel' => 'Hides the label from view; assistive technology still reads it.',
            'placeholder' => 'Text shown inside the empty field.',
            'tip' => 'Hint text shown in a tooltip over the field.',
            'tipLead' => 'Short bold lead before the tooltip text.',
            'hideHint' => 'Moves the range hint into the placeholder; it stays in the markup for assistive technology.',
            'decimals' => 'Decimal places the field accepts; null keeps whole numbers only.',
            'mark' => 'Short mark drawn beside the unit, such as a dimension letter.',
        ],
    ],
    'discount-rows' => [
        'props' => [
            'rows' => 'Discount rows.',
        ],
    ],
    'divider' => [
        'props' => [
            'orientation' => 'horizontal or vertical.',
            'label' => 'Text inside the rule.',
            'spacing' => 'Space around.',
            'strong' => 'Darker line.',
            'decorative' => 'Hidden from assistive technology.',
        ],
    ],
    'document-preview' => [
        'props' => [
            'name' => 'Document name.',
            'url' => 'Document address.',
            'id' => 'Id of the preview dialog.',
            'type' => 'File type.',
            'size' => 'File size.',
            'pages' => 'Page count.',
            'unavailable' => 'Says the file is not there.',
            'previewable' => 'Offers the preview.',
        ],
    ],
    'download-block' => [
        'props' => [
            'block' => 'Download content block.',
        ],
    ],
    'drawer' => [
        'props' => [
            'name' => 'Drawer name.',
            'title' => 'Heading.',
            'side' => 'left or right.',
        ],
        'slots' => [
            'default' => 'Body.',
        ],
    ],
    'empty-results' => [
        'props' => [
            'query' => 'Searched text.',
            'suggestions' => 'Suggested links.',
            'resetUrl' => 'Address of the whole list.',
        ],
        'slots' => [
            'default' => 'Extra actions.',
        ],
    ],
    'measure-drawing' => [
        'props' => [
            'figure' => 'The number written on the width line, 404 by default.',
        ],
        'slots' => [],
    ],
    'empty-state' => [
        'props' => [
            'title' => 'Heading.',
            'description' => 'Sentence.',
            'level' => 'Heading element level; the look does not change.',
        ],
        'slots' => [
            'default' => 'Actions.',
        ],
    ],
    'error-summary' => [
        'props' => [
            'messages' => 'Field messages; empty takes the validation errors.',
            'targets' => 'Field name to element id map.',
        ],
    ],
    'event-card' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'startsAt' => 'Start time.',
            'endsAt' => 'End time.',
            'place' => 'Venue.',
            'summary' => 'Short text.',
            'registerHref' => 'Registration address.',
            'status' => 'open, full, cancelled or past.',
            'level' => 'Heading element level; the look does not change.',
        ],
    ],
    'fabric-facts' => [
        'props' => [
            'option' => 'Chosen fabric data.',
            'locale' => 'Language of the values.',
            'picture' => 'Fabric photo.',
        ],
    ],
    'fabric-table' => [
        'props' => [
            'columns' => 'Column headings.',
            'rows' => 'Fabric rows.',
        ],
    ],
    'facet-values' => [
        'props' => [
            'facet' => 'Filter definition.',
            'values' => 'Values with counts.',
            'variant' => 'chips (default) or panel: the listing panel look, with each count apart, a picked value dark with a tick and colours as a two-column list of square, name and count.',
            'foldAfter' => 'Panel variant: values shown before "Show all"; a picked value is never folded and fewer than three hidden values do not fold.',
        ],
    ],
    'faq' => [
        'props' => [
            'items' => 'Question rows.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
            'level' => 'Heading element level; the look does not change.',
            'bare' => 'Draws only the list.',
        ],
    ],
    'feature-grid' => [
        'props' => [
            'items' => 'Feature rows with title, text, icon and href.',
            'columns' => 'Columns on wide screens, 1 to 4.',
            'title' => 'Heading text, already translated.',
            'level' => 'Heading element level; the look does not change.',
            'layout' => 'Layout handed to every feature item.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
    ],
    'feature-item' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'text' => 'Sentence about the feature.',
            'icon' => 'Heroicon name.',
            'href' => 'Address the element links to.',
            'linkLabel' => 'Text of the link when href is given.',
            'level' => 'Heading element level; the look does not change.',
            'layout' => 'stacked or beside the icon.',
        ],
    ],
    'field' => [
        'props' => [
            'label' => 'Label.',
            'name' => 'Control id.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'required' => 'Marks the field as required.',
            'hideLabel' => 'Keeps the label for assistive technology.',
            'for' => 'The id of the control when it differs from its name (two controls of one name on a page).',
            'optional' => 'Writes the optional mark beside the label.',
            'hideHint' => 'Hides the hint from view; assistive technology still reads it.',
        ],
        'slots' => [
            'default' => 'The control.',
        ],
    ],
    'fieldset' => [
        'props' => [
            'legend' => 'Group question.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'boxed' => 'Draws a frame.',
            'name' => 'Target id of the error summary.',
            'gap' => 'Gap class.',
            'tone' => 'danger colour.',
            'legendHidden' => 'Keeps the legend for assistive technology.',
            'legendClass' => 'Legend classes.',
        ],
        'slots' => [
            'default' => 'Controls.',
        ],
    ],
    'file-uploader' => [
        'props' => [
            'name' => 'Field name and id.',
            'label' => 'Visible or accessible name, already translated.',
            'accept' => 'Allowed types.',
            'maxBytes' => 'Largest file in bytes.',
            'maxFiles' => 'Most files.',
            'files' => 'Already attached files.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'required' => 'Marks the field as required.',
            'optional' => 'Writes the optional mark beside the label.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
        ],
    ],
    'filter-chip' => [
        'props' => [
            'label' => 'Filter name.',
        ],
    ],
    'filter-group' => [
        'props' => [
            'label' => 'Group name.',
            'collapsible' => 'Folds the group.',
            'open' => 'Initial fold state.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
            'count' => 'Picked values; above zero a dark square count stands beside the heading.',
            'clear' => 'Livewire call that drops the picks of the group, offered at its end while count is above zero.',
        ],
        'slots' => [
            'default' => 'Values.',
        ],
    ],
    'footer' => [
        'props' => [
            'columns' => 'Link columns.',
        ],
    ],
    'footnote' => [
        'props' => [
            'number' => 'Note number.',
            'group' => 'Keeps several note sets apart.',
        ],
    ],
    'footnote-list' => [
        'props' => [
            'notes' => 'Note texts.',
            'group' => 'Group of the marks.',
        ],
    ],
    'form-stepper' => [
        'props' => [
            'steps' => 'Step keys and labels.',
            'label' => 'Visible or accessible name, already translated.',
            'review' => 'Adds the review step.',
            'submitLabel' => 'Text of the final button.',
            'confirmed' => 'Shows the confirmed state.',
            'confirmedText' => 'Sentence of the confirmed state.',
        ],
        'slots' => [
            'default' => 'Step panels marked data-form-step.',
        ],
    ],
    'free-shipping-progress' => [
        'props' => [
            'thresholdMinor' => 'Free shipping limit in minor units.',
            'currentMinor' => 'Basket amount in minor units.',
            'currency' => 'Currency code.',
        ],
    ],
    'gallery' => [
        'props' => [
            'images' => 'Picture rows.',
            'productName' => 'Product name.',
            'badges' => 'Badges laid over the top left corner of the picture, label by variant.',
            'video' => 'Product video shown as the last slide.',
            'topEnd' => 'Badge laid over the top right corner of the picture (the made-to-measure badge).',
            'topEndHint' => 'Hint that opens on hover and focus over the top right badge.',
        ],
    ],
    'gift-note' => [
        'props' => [
            'name' => 'Field name.',
            'max' => 'Character limit.',
            'enabled' => 'Box starts open.',
            'value' => 'Initial text.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'id' => 'Keeps two notes apart.',
        ],
    ],
    'grid' => [
        'props' => [
            'min' => 'Smallest card width, sm, md or lg.',
        ],
        'slots' => [
            'default' => 'List items.',
        ],
    ],
    'guarantee-notice' => [
        'props' => [
            'notice' => 'Uploaded guarantee notice.',
        ],
    ],
    'header' => [
        'props' => [
            'menu' => 'Menu rows.',
            'cartCount' => 'Items in the cart.',
            'cartUrl' => 'Cart address.',
            'accountUrl' => 'Account address.',
            'searchUrl' => 'Search address.',
            'homeUrl' => 'Home address.',
            'liveSearch' => 'Live search box.',
            'minimal' => 'Checkout bar without menu.',
            'alternates' => 'Language addresses.',
        ],
    ],
    'helper-text' => [
        'props' => [
            'kind' => 'hint, caption, legal or success.',
            'tone' => 'Colour role.',
            'size' => 'Text size.',
            'as' => 'Element.',
            'live' => 'Live region.',
        ],
        'slots' => [
            'default' => 'Text.',
        ],
    ],
    'hero' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'eyebrow' => 'Short line above the heading.',
            'lead' => 'Introduction sentence under the heading.',
            'level' => 'Heading element level; the look does not change.',
            'primary' => 'Main call to action as label and href.',
            'secondary' => 'Second call to action as label and href.',
            'image' => 'Picture of the hero.',
            'alt' => 'Text alternative of the picture.',
            'variant' => 'plain, split or picture behind the text.',
            'mediaSide' => 'Side the picture stands on from the large breakpoint.',
            'size' => 'md or lg spacing of the block.',
            'align' => 'start or center.',
            'marked' => 'Draws the corner marks.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
        'slots' => [
            'default' => 'Content under the lead.',
            'media' => 'Own media in place of the picture.',
            'actions' => 'Own buttons in place of primary and secondary.',
        ],
    ],
    'honeypot' => [
        'props' => [
            'model' => 'Livewire property of the trap.',
        ],
    ],
    'icon' => [
        'props' => [
            'name' => 'Heroicon name.',
            'size' => 'xs, sm, md, lg or xl.',
            'label' => 'Accessible name; empty means decoration.',
        ],
    ],
    'icon-button' => [
        'props' => [
            'icon' => 'Heroicon name; empty when the slot draws two marks.',
            'label' => 'Accessible name.',
            'variant' => 'plain, outline, inverse or cover (an unmarked surface over its block).',
            'href' => 'Address the element links to.',
            'type' => 'Button type.',
            'tall' => 'Draws the tall, narrow form used at the edge of a slider.',
        ],
        'slots' => [
            'default' => 'Own icons.',
        ],
    ],
    'image-fallback' => [
        'props' => [
            'alt' => 'Text alternative.',
            'ratio' => 'Aspect ratio class.',
            'retry' => 'Offers to load again.',
            'icon' => 'Placeholder icon.',
            'broken' => 'Starts in the failed state.',
            'compact' => 'Icon only, for thumbnails.',
        ],
        'slots' => [
            'default' => 'The picture.',
        ],
    ],
    'image-text' => [
        'props' => [
            'block' => 'Image and text content block.',
        ],
    ],
    'info-panel' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'variant' => 'neutral, info, success, warning or danger.',
            'icon' => 'Heroicon name.',
            'collapsible' => 'Lets the panel fold.',
            'open' => 'Initial fold state.',
            'level' => 'Heading element level; the look does not change.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
        'slots' => [
            'default' => 'Body.',
            'actions' => 'Actions.',
        ],
    ],
    'inline-loading' => [
        'props' => [
            'state' => 'active, finished or failed.',
            'text' => 'Status sentence.',
        ],
    ],
    'input' => [
        'props' => [
            'name' => 'Field name and id.',
            'type' => 'Input type.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'model' => 'Livewire property.',
            'debounceMs' => 'Update delay.',
            'unitId' => 'Id of the unit text.',
            'id' => 'Element id when it differs from the name.',
        ],
    ],
    'input-group' => [
        'props' => [
            'name' => 'Field name and id.',
            'label' => 'Visible or accessible name, already translated.',
            'type' => 'Input type.',
            'value' => 'Current value.',
            'prefix' => 'Text before the value.',
            'suffix' => 'Text after the value.',
            'iconStart' => 'Leading icon.',
            'iconEnd' => 'Trailing icon.',
            'maxlength' => 'Maximum length.',
            'counter' => 'Shows the character count.',
            'mask' => 'phone, iban, card-last4 or date preset.',
            'clearable' => 'Offers a clear button.',
            'placeholder' => 'Example text.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'required' => 'Marks the field as required.',
            'optional' => 'Writes the optional mark beside the label.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'readonly' => 'Shows the value without letting it change.',
        ],
    ],
    'instagram-grid' => [
        'props' => [
            'items' => 'Post rows.',
        ],
    ],
    'install-prompt' => [
        'props' => [
            'name' => 'Sheet name.',
        ],
    ],
    'job-application-form' => [
        'props' => [
            'roles' => 'Open roles to choose from.',
            'action' => 'Address the form posts to.',
            'idPrefix' => 'Prefix of every field id.',
            'fieldErrors' => 'Errors keyed by field name.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'readonly' => 'Shows the value without letting it change.',
            'submitting' => 'Locks the form while it is sent.',
            'success' => 'Shows the received state.',
            'preview' => 'Draws the form without posting.',
            'privacyHref' => 'Address of the privacy notice.',
            'title' => 'Heading text, already translated.',
            'selectedRole' => 'Preselected role.',
        ],
    ],
    'keep-configuration' => [
        'props' => [
            'name' => 'Configuration key.',
        ],
    ],
    'currency-choices' => [
        'props' => [
            'choices' => 'Currency choices of the active zones.',
        ],
    ],
    'flag' => [
        'props' => [
            'tag' => 'Language tag, e.g. the one of the language row.',
        ],
    ],
    'language-layer' => [
        'props' => [
            'alternates' => 'Addresses per language tag for a view whose address names no shop page.',
        ],
    ],
    'language-links' => [
        'props' => [
            'links' => 'Language links.',
        ],
    ],
    'language-switcher' => [
        'props' => [
            'alternates' => 'Language addresses.',
        ],
    ],
    'layout' => [
        'props' => [
            'title' => 'Document title.',
            'description' => 'Meta description.',
            'canonical' => 'Canonical address.',
            'robots' => 'Robots value.',
            'pageType' => 'Analytics page type.',
            'alternates' => 'hreflang addresses.',
            'hideTabBar' => 'Hides the tab bar.',
            'jsComponents' => 'Script components to load.',
            'seo' => 'Search engine record.',
            'markdownUrl' => 'Markdown mirror.',
            'jsonLd' => 'Structured data.',
            'storePage' => 'Page record.',
            'article' => 'Article record.',
            'head' => 'Extra head markup.',
            'keywords' => 'Keywords of the page, written as the keywords meta tag.',
        ],
        'slots' => [
            'default' => 'Page content.',
            'header' => 'Own header.',
            'footer' => 'Own footer.',
        ],
    ],
    'lightbox' => [
        'props' => [
            'images' => 'Picture rows.',
            'label' => 'Name of the gallery.',
            'variant' => '"grid" (default: three or four columns that fill the width) or "strip" (80px thumbnails in one wrapping row, for pictures beside text such as a review).',
        ],
    ],
    'line-choices' => [
        'props' => [
            'choices' => 'Chosen option rows.',
        ],
    ],
    'line-picture' => [
        'props' => [
            'picture' => 'Picture data.',
            'colour' => 'Colour of the drawing.',
            'compact' => 'The 44px picture of the menu product lists instead of the 64px one.',
        ],
    ],
    'link' => [
        'props' => [
            'href' => 'Address the element links to.',
            'mark' => 'Draws the outside-link mark.',
            'external' => 'Forces the new tab behaviour.',
            'download' => 'Turns the link into a download.',
            'fileType' => 'File type written after the text.',
            'fileSize' => 'File size written after the text.',
            'icon' => 'Heroicon name.',
            'iconPosition' => 'start or end.',
            'prefetch' => 'Client side prefetch.',
            'standalone' => 'Takes presses on 44px.',
        ],
        'slots' => [
            'default' => 'Link text.',
        ],
    ],
    'list-row' => [
        'props' => [
            'title' => 'Row name.',
            'description' => 'Second line.',
            'meta' => 'Value at the end.',
            'href' => 'Address the element links to.',
            'icon' => 'Leading icon.',
        ],
    ],
    'load-more' => [
        'props' => [
            'id' => 'Prefix of the status id.',
            'shown' => 'Number of the last item on the screen.',
            'from' => 'Number of the first item on the screen; above 1 the status names the range.',
            'paginator' => 'Laravel paginator that gives the counts and the next page.',
            'total' => 'Items in all.',
            'nextUrl' => 'Address of the next page.',
            'action' => 'Livewire method that loads the next batch.',
            'loading' => 'Busy state: aria-busy and no second press.',
            'append' => 'Selector of the list the next cards are added to.',
        ],
    ],
    'locale-menu' => [
        'props' => [
            'alternates' => 'Addresses per language tag for a view whose address names no shop page.',
            'id' => 'Panel id.',
            'variant' => 'dropdown (default) or sheet: the button that opens the phone sheet.',
        ],
    ],
    'locale-suggestion' => [
        'props' => [
            'options' => 'Suggested languages.',
        ],
    ],
    'map-card' => [
        'props' => [
            'name' => 'Name of the place.',
            'address' => 'Postal address.',
            'latitude' => 'Latitude for the map links.',
            'longitude' => 'Longitude for the map links.',
            'hours' => 'Opening hour rows.',
            'phone' => 'Telephone number.',
            'level' => 'Heading element level; the look does not change.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
    ],
    'measure-guarantee' => [
        'props' => [
            'offer' => 'Guarantee data.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
    ],
    'measure-help' => [
        'props' => [
            'help' => 'Help of one chosen value.',
        ],
    ],
    'mega-panel' => [
        'props' => [
            'item' => 'Header item data.',
        ],
    ],
    'modal' => [
        'props' => [
            'name' => 'Dialog name.',
            'title' => 'Heading.',
            'side' => 'Unused side of the shared dialog.',
        ],
        'slots' => [
            'default' => 'Body.',
        ],
    ],
    'multi-select' => [
        'props' => [
            'name' => 'Field name.',
            'label' => 'Visible or accessible name, already translated.',
            'options' => 'Value and label pairs.',
            'selected' => 'Chosen values.',
            'max' => 'Most choices allowed.',
            'selectAll' => 'Offers select all.',
            'placeholder' => 'Example text.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'required' => 'Marks the field as required.',
            'optional' => 'Writes the optional mark beside the label.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'loading' => 'Shows the busy state.',
        ],
    ],
    'news-card' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'date' => 'Publication date.',
            'summary' => 'Short text.',
            'category' => 'Category written beside the date.',
            'href' => 'Address the element links to.',
            'level' => 'Heading element level; the look does not change.',
        ],
    ],
    'google-rating' => [
        'props' => [],
    ],
    'newsletter-band' => [
        'props' => [
            'live' => 'Binds the fields to the Livewire newsletter form instead of posting the page.',
            'sent' => 'Shows the confirmation state.',
            'failure' => 'Refusal shown under the form, already translated.',
            'emailError' => 'Error of the email field.',
        ],
    ],
    'newsletter-signup' => [
        'props' => [
            'action' => 'Address the form posts to.',
            'idPrefix' => 'Prefix of every field id.',
            'title' => 'Heading text, already translated.',
            'text' => 'Sentence under the heading.',
            'error' => 'Error of the email field.',
            'consentError' => 'Error of the consent box.',
            'sent' => 'Shows the confirmation state.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'submitting' => 'Locks the form while it is sent.',
            'preview' => 'Draws the form without posting.',
            'privacyHref' => 'Address of the privacy notice.',
        ],
    ],
    'number-stepper' => [
        'props' => [
            'name' => 'Field name and id.',
            'label' => 'Visible or accessible name, already translated.',
            'value' => 'Current value.',
            'min' => 'Smallest value.',
            'max' => 'Largest value.',
            'step' => 'Step.',
            'unit' => 'Unit written beside the field.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'decreaseLabel' => 'Name of the minus button.',
            'increaseLabel' => 'Name of the plus button.',
        ],
    ],
    'offer-card' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'summary' => 'Short description.',
            'href' => 'Address the element links to.',
            'linkLabel' => 'Text of the action link.',
            'icon' => 'Heroicon name.',
            'image' => 'Picture address.',
            'alt' => 'Text alternative of the picture.',
            'eyebrow' => 'Line above the title.',
            'items' => 'Outcome bullets.',
            'kind' => 'service, solution or sector look.',
            'level' => 'Heading element level; the look does not change.',
        ],
    ],
    'offer-list' => [
        'props' => [
            'offers' => 'Offer rows.',
            'placement' => 'Where they are listed.',
        ],
    ],
    'option-card' => [
        'props' => [
            'landscape' => 'Shows the picture as a 4:3 landscape instead of a square.',
            'zoomable' => 'Whether a magnifier button over the picture opens it large (default true; needs an image).',
            'name' => 'Value name.',
            'description' => 'Value description.',
            'image' => 'Picture.',
            'colour' => 'Colour.',
            'effect' => 'Price effect.',
            'soldOut' => 'Marks no stock.',
            'selected' => 'Chosen state.',
            'disabled' => 'Blocked but focusable.',
            'reserveImage' => 'Keeps the picture space when the choice has no picture, so a row of cards lines up.',
        ],
    ],
    'option-pill' => [
        'props' => [
            'selected' => 'Chosen state.',
            'disabled' => 'Blocked but focusable.',
            'reason' => 'Why it is blocked.',
        ],
        'slots' => [
            'default' => 'Value text.',
        ],
    ],
    'order-confirmation-summary' => [
        'props' => [
            'number' => 'Order number.',
            'email' => 'Confirmation address.',
            'nextSteps' => 'Following steps.',
            'deliveryEstimate' => 'Delivery sentence.',
            'documents' => 'Order documents.',
        ],
        'slots' => [
            'action' => 'State, transfer or payment panel.',
        ],
    ],
    'order-summary' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'rows' => 'Amount rows.',
            'totalLabel' => 'Label of the total.',
            'total' => 'Total amount.',
            'collapsible' => 'Folds the summary and keeps the total in view.',
            'keepOpen' => 'Keeps the fold state through Livewire renders.',
        ],
        'slots' => [
            'items' => 'Order lines.',
            'notes' => 'Notes under the amounts.',
            'footer' => 'Actions under the summary.',
        ],
    ],
    'order-timeline' => [
        'props' => [
            'steps' => 'Steps with label, state and date.',
            'carrier' => 'Carrier name.',
            'trackingNumber' => 'Tracking number.',
            'trackingUrl' => 'Tracking address.',
        ],
    ],
    'otp-field' => [
        'props' => [
            'name' => 'Field name.',
            'label' => 'Visible or accessible name, already translated.',
            'length' => 'Number of digits.',
            'value' => 'Current value.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'readonly' => 'Shows the value without letting it change.',
        ],
        'slots' => [
            'resend' => 'Resend control.',
        ],
    ],
    'page-header' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'description' => 'Sentence under the heading.',
            'breadcrumbs' => 'Trail rows.',
            'meta' => 'Meta lines.',
            'chips' => 'Fact chips.',
            'step' => 'Checkout step 1 to 3.',
            'schema' => 'Prints breadcrumb data.',
            'level' => 'Heading element level; the look does not change.',
            'clamp' => 'Folds a long description.',
        ],
        'slots' => [
            'default' => 'Header actions.',
        ],
    ],
    'pagination' => [
        'props' => [
            'paginator' => 'Laravel paginator.',
            'firstUrl' => 'Clean address of the first page.',
            'append' => 'Selector of the list the next cards are added to.',
        ],
    ],
    'partner-logos' => [
        'props' => [
            'items' => 'Partners with name, logo and href.',
            'title' => 'Heading text, already translated.',
            'grayscale' => 'Draws the logos without colour.',
            'layout' => 'grid or row.',
            'level' => 'Heading element level; the look does not change.',
        ],
    ],
    'password-field' => [
        'props' => [
            'name' => 'Field name and id.',
            'label' => 'Visible or accessible name, already translated.',
            'mode' => 'new or current, for autocomplete.',
            'meter' => 'Shows the strength meter.',
            'minLength' => 'Minimum length.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'required' => 'Marks the field as required.',
            'optional' => 'Writes the optional mark beside the label.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'readonly' => 'Shows the value without letting it change.',
            'value' => 'Initial value.',
        ],
    ],
    'payment-marks' => [
        'props' => [
            'marks' => 'Payment method marks.',
        ],
    ],
    'payment-state-panel' => [
        'props' => [
            'state' => 'processing, verifying, redirecting, pending, declined, failed, unavailable or session_expired.',
            'message' => 'Own sentence.',
            'reason' => 'Provider reason.',
            'reasonLang' => 'Language of the reason.',
            'actions' => 'Ways forward.',
        ],
        'slots' => [
            'default' => 'Extra content.',
        ],
    ],
    'phone-input' => [
        'props' => [
            'name' => 'Field name.',
            'countries' => 'Country list with codes.',
            'country' => 'Chosen country.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'model' => 'Livewire property of the number.',
            'countryName' => 'Livewire property of the country.',
        ],
    ],
    'popover' => [
        'props' => [
            'id' => 'Id of the panel.',
            'label' => 'Text of the trigger.',
            'title' => 'Heading of the panel.',
            'placement' => 'Side the panel opens to.',
        ],
        'slots' => [
            'default' => 'Panel body.',
            'actions' => 'Buttons at the foot.',
        ],
    ],
    'post-list' => [
        'props' => [
            'items' => 'Blog post rows.',
        ],
    ],
    'postal-code-field' => [
        'props' => [
            'name' => 'Field name.',
            'label' => 'Visible or accessible name, already translated.',
            'country' => 'Country code of the mask.',
            'source' => 'Name of the country field it follows.',
            'value' => 'Initial value.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'required' => 'Marks the field as required.',
            'optional' => 'Writes the optional mark beside the label.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'readonly' => 'Shows the value without letting it change.',
        ],
    ],
    'press-kit' => [
        'props' => [
            'items' => 'Downloadable files.',
            'title' => 'Heading text, already translated.',
            'description' => 'Introduction text.',
            'contact' => 'Press contact data.',
            'level' => 'Heading element level; the look does not change.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
    ],
    'price' => [
        'props' => [
            'amount' => 'Amount in minor units.',
            'compareAt' => 'Earlier amount from the reference price rule.',
            'size' => 'md or lg.',
            'suffix' => 'Words after the amount.',
            'startingFrom' => 'Marks a starting price.',
            'quietLabel' => 'Keeps the "from" words for assistive technology and crawlers but does not draw them.',
        ],
    ],
    'price-range' => [
        'props' => [
            'name' => 'Field name prefix.',
            'label' => 'Visible or accessible name, already translated.',
            'min' => 'Lowest price in minor units.',
            'max' => 'Highest price in minor units.',
            'step' => 'Step in minor units.',
            'low' => 'Chosen low.',
            'high' => 'Chosen high.',
            'currency' => 'Currency code.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'modelMin' => 'Livewire property of the low value.',
            'modelMax' => 'Livewire property of the high value.',
            'legendHidden' => 'Keeps the legend for assistive technology.',
        ],
    ],
    'product-card' => [
        'props' => [
            'name' => 'Product name.',
            'url' => 'Product address.',
            'card' => 'Whole card data array.',
            'inStock' => 'Sold out when false.',
            'layout' => 'grid or list.',
            'price' => 'Amount.',
            'compareAt' => 'Earlier amount.',
            'fromPrice' => 'Starting price.',
            'size' => 'Size of the starting price.',
            'image' => 'Picture data.',
            'badge' => 'Badge text.',
            'badgeVariant' => 'Badge variant.',
            'notifyUrl' => 'Stock alert address; implies sold out.',
            'productId' => 'Id for favourites.',
            'rating' => 'Average rating.',
            'ratingCount' => 'Rating count.',
            'publicId' => 'Public id for compare and quick view.',
            'priority' => 'Loads the picture first.',
            'extras' => 'Colours and making time.',
            'compare' => 'Offers comparison.',
            'loading' => 'Busy placeholder.',
        ],
        'slots' => [
            'default' => 'Extra content.',
        ],
    ],
    'product-limits' => [
        'props' => [
            'text' => 'Limit text.',
            'bare' => 'Print only the content, without the section and heading, when the block sits inside a product tab that prints its own heading.',
        ],
    ],
    'product-media' => [
        'props' => [
            'gallery' => 'Picture rows.',
            'name' => 'Product name.',
            'badges' => 'Badges laid over the top left corner of the picture, label by variant.',
            'video' => 'Product video shown in the gallery.',
            'topEnd' => 'Badge laid over the top right corner of the picture (the made-to-measure badge).',
            'topEndHint' => 'Hint that opens on hover and focus over the top right badge.',
        ],
    ],
    'product-safety' => [
        'props' => [
            'warning' => 'Safety warning.',
            'notices' => 'Operator notices.',
            'bare' => 'Print only the content, without the section and heading, when the block sits inside a product tab that prints its own heading.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
    ],
    'product-section' => [
        'props' => [
            'products' => 'Product card data.',
            'variant' => 'featured, related, complementary or recent.',
            'title' => 'Own heading.',
            'layout' => 'grid or scroller.',
            'moreUrl' => 'Address of the whole list.',
        ],
    ],
    'product-warranty' => [
        'props' => [
            'rows' => 'Warranty rows.',
            'bare' => 'Print only the content, without the section and heading, when the block sits inside a product tab that prints its own heading.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
    ],
    'production-line' => [
        'props' => [
            'days' => 'Working days.',
            'estimatedDate' => 'Estimated date.',
            'text' => 'Replaces the day count in the sentence, for example a range.',
        ],
    ],
    'progress-bar' => [
        'props' => [
            'id' => 'Id of the progress element.',
            'label' => 'Visible or accessible name, already translated.',
            'value' => 'Progress; empty means unknown.',
            'max' => 'Value that means finished.',
            'size' => 'default or small.',
            'state' => 'default, success or error.',
            'helper' => 'Sentence under the bar.',
        ],
    ],
    'progress-indicator' => [
        'props' => [
            'steps' => 'Steps with label and state.',
            'label' => 'Accessible name of the list.',
            'orientation' => 'horizontal or vertical.',
            'switchable' => 'Draws every state mark for a script.',
            'compact' => 'Short row for a page header: horizontal on every width, whole steps wrap.',
        ],
    ],
    'project-card' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'category' => 'Kind of project.',
            'location' => 'Place.',
            'year' => 'Year.',
            'image' => 'Picture address.',
            'alt' => 'Text alternative of the picture.',
            'href' => 'Address the element links to.',
            'status' => 'Status written as a badge.',
            'level' => 'Heading element level; the look does not change.',
        ],
    ],
    'promo-terms' => [
        'props' => [
            'validFrom' => 'Start.',
            'validUntil' => 'End.',
            'minimumBasket' => 'Smallest basket.',
            'lowestPrice' => 'Lowest earlier price.',
            'lowestPriceDays' => 'Days of that window.',
            'conditions' => 'Extra conditions.',
            'open' => 'Starts open.',
        ],
    ],
    'prose' => [
        'props' => [
            'tag' => 'Element of the reading column.',
        ],
        'slots' => [
            'default' => 'Rich text.',
        ],
    ],
    'quantity' => [
        'props' => [
            'quantity' => 'Current count.',
            'max' => 'Largest count.',
            'compact' => 'Hides the visible label.',
            'itemName' => 'Item named by the buttons.',
            'decreaseAction' => 'Livewire call of minus.',
            'increaseAction' => 'Livewire call of plus.',
            'setAction' => 'Livewire call of a typed number with :value.',
        ],
    ],
    'quick-view' => [
        'props' => [
            'name' => 'Dialog name.',
            'productName' => 'Product name.',
            'url' => 'Product address.',
            'price' => 'Amount.',
            'compareAt' => 'Earlier amount.',
            'image' => 'Picture data.',
            'options' => 'Option rows.',
        ],
        'slots' => [
            'default' => 'Add to cart area.',
        ],
    ],
    'quick-view-body' => [
        'props' => [
            'productName' => 'Product name.',
            'url' => 'Product address.',
            'price' => 'Amount.',
            'compareAt' => 'Earlier amount.',
            'image' => 'Picture data.',
            'options' => 'Option rows.',
            'heading' => 'Heading id or level.',
            'summary' => 'Short text.',
            'notes' => 'Notes under the price.',
            'startingFrom' => 'Says the price is the starting one.',
        ],
        'slots' => [
            'default' => 'Add to cart area.',
        ],
    ],
    'quick-view-button' => [
        'props' => [
            'product' => 'Public id of the product.',
            'name' => 'Product name used in the button name.',
            'iconOnly' => 'A square mark without words, for the tools over a card picture.',
        ],
    ],
    'quote-request-form' => [
        'props' => [
            'products' => 'Products to choose from.',
            'action' => 'Address the form posts to.',
            'idPrefix' => 'Prefix of every field id.',
            'fieldErrors' => 'Errors keyed by field name.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'readonly' => 'Shows the value without letting it change.',
            'submitting' => 'Locks the form while it is sent.',
            'success' => 'Shows the received state.',
            'preview' => 'Draws the form without posting.',
            'privacyHref' => 'Address of the privacy notice.',
            'title' => 'Heading text, already translated.',
            'selectedProduct' => 'Preselected product.',
        ],
    ],
    'radio' => [
        'props' => [
            'name' => 'Group name.',
            'label' => 'Label text.',
            'value' => 'Submitted value.',
            'count' => 'Result count.',
            'id' => 'Control id.',
            'description' => 'Second line.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'invalid' => 'Marks invalid without its own message.',
            'hideLabel' => 'Keeps the label for assistive technology.',
        ],
    ],
    'rating-distribution' => [
        'props' => [
            'counts' => 'Votes per star.',
            'average' => 'Average rating.',
            'urls' => 'Filter address per star.',
            'selected' => 'Chosen star.',
            'clearUrl' => 'Address that clears the star filter.',
            'variant' => 'default, or summary for the review summary of a product page.',
            'action' => 'Summary: the Livewire action a filter row runs with its star; without it the rows stay plain.',
            'photos' => 'Summary: how many reviews have photos; the photo row shows when there are any.',
            'photosAction' => 'Summary: the Livewire action of the photo row.',
            'photosSelected' => 'Summary: the photo row is the chosen filter.',
        ],
    ],
    'region-selector' => [
        'props' => [
            'id' => 'Id of the country select.',
        ],
    ],
    'related-content' => [
        'props' => [
            'items' => 'Related pages with title, type, date and href.',
            'title' => 'Heading text, already translated.',
            'level' => 'Heading element level; the look does not change.',
        ],
    ],
    'resource-list' => [
        'props' => [
            'items' => 'File rows with name, type, size, date and href.',
            'title' => 'Heading text, already translated.',
            'level' => 'Heading element level; the look does not change.',
        ],
    ],
    'responsive-image' => [
        'props' => [
            'image' => 'Picture data.',
            'alt' => 'Text alternative.',
            'sizes' => 'Sizes attribute.',
            'fallback' => 'Draws the placeholder on failure.',
        ],
    ],
    'result-count' => [
        'props' => [
            'shown' => 'Items shown.',
            'total' => 'Items found.',
            'loading' => 'Results are reloading.',
        ],
    ],
    'retry-block' => [
        'props' => [
            'message' => 'What could not load.',
            'retryAction' => 'Livewire method that retries.',
            'retryLabel' => 'Text of the retry.',
            'retrying' => 'Retry in progress.',
            'reportUrl' => 'Address to report it.',
            'retryAttributes' => 'Extra attributes of the retry.',
        ],
    ],
    'return-guard-notice' => [
        'props' => [
            'returnUrl' => 'Safe way back.',
            'guard' => 'Browser asks before leaving.',
            'returnLabel' => 'Text of the way back.',
        ],
    ],
    'search-filters' => [
        'props' => [
            'filters' => 'Filter definitions.',
            'categoryParam' => 'Category query name.',
            'query' => 'Searched text.',
            'layout' => 'row, or column when the filters stand beside the results.',
        ],
    ],
    'search-option' => [
        'props' => ['id' => 'Id of the option, named by the combobox as its active descendant.', 'item' => 'Name or highlighted parts, address, and for a product its price, stock state and picture.', 'product' => 'Draws the picture, price and stock state.'],
    ],
    'search-help' => [
        'props' => [
            'help' => 'Help suggestions.',
        ],
    ],
    'search-suggestions' => [
        'props' => [
            'id' => 'Id of the listbox.',
            'query' => 'Typed text, marked in results.',
            'suggestions' => 'Query suggestions.',
            'recent' => 'Recent searches.',
            'products' => 'Product hits.',
            'allUrl' => 'Address of all results.',
            'state' => 'ready, loading or empty.',
            'input' => 'Id of the search field.',
        ],
    ],
    'section' => [
        'props' => [
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
            'variant' => 'Band background.',
            'width' => 'page, wide, narrow or prose.',
            'level' => 'Heading element level; the look does not change.',
            'title' => 'Heading text, already translated.',
            'description' => 'Sentence under the heading.',
        ],
        'slots' => [
            'default' => 'Body.',
            'heading' => 'Own heading.',
        ],
    ],
    'section-heading' => [
        'props' => [
            'number' => 'Section number.',
            'eyebrow' => 'Line above.',
            'title' => 'Heading.',
            'link' => 'Address of the whole list.',
            'linkLabel' => 'Text of that link.',
            'level' => 'Heading element level; the look does not change.',
            'description' => 'Sentence under the heading.',
            'centered' => 'Centres the heading block.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
    ],
    'sector-card' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'summary' => 'Short description.',
            'href' => 'Address the element links to.',
            'linkLabel' => 'Text of the action link.',
            'icon' => 'Heroicon name.',
            'image' => 'Picture address.',
            'alt' => 'Text alternative of the picture.',
            'eyebrow' => 'Line above the title.',
            'items' => 'Outcome bullets.',
            'level' => 'Heading element level; the look does not change.',
        ],
    ],
    'select' => [
        'props' => [
            'name' => 'Field name.',
            'options' => 'Value and label pairs.',
            'selected' => 'Chosen value.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'readonly' => 'Shows the value without letting it change.',
            'id' => 'Own id.',
        ],
        'slots' => [
            'default' => 'Own options.',
        ],
    ],
    'service-card' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'summary' => 'Short description.',
            'href' => 'Address the element links to.',
            'linkLabel' => 'Text of the action link.',
            'icon' => 'Heroicon name.',
            'image' => 'Picture address.',
            'alt' => 'Text alternative of the picture.',
            'eyebrow' => 'Line above the title.',
            'items' => 'Outcome bullets.',
            'level' => 'Heading element level; the look does not change.',
        ],
    ],
    'session-expired-panel' => [
        'props' => [
            'restoreUrl' => 'Address that restores the cart.',
            'restoreAction' => 'Livewire method that restores.',
            'signInUrl' => 'Sign in address.',
        ],
    ],
    'share-links' => [
        'props' => [
            'url' => 'Address that is shared.',
            'title' => 'Heading text, already translated.',
            'networks' => 'Networks offered as links.',
            'heading' => 'Heading above the links.',
        ],
    ],
    'shell-menu' => [
        'props' => [
            'menu' => 'Header menu.',
            'categories' => 'Category rows.',
        ],
    ],
    'shop-location' => [
        'props' => [
            'heading' => 'Heading text.',
        ],
        'slots' => [
            'default' => 'Extra content.',
        ],
    ],
    'sitemap-list' => [
        'props' => [
            'sections' => 'Named lists of links.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
    ],
    'size-guide' => [
        'props' => [
            'limits' => 'Rows of minimum and maximum sizes.',
            'name' => 'Dialog name.',
            'id' => 'Overrides the dialog name when two guides stand on one page.',
        ],
        'slots' => [
            'default' => 'Extra content in the dialog.',
        ],
    ],
    'skeleton' => [
        'props' => [
            'variant' => 'line, card or media.',
        ],
    ],
    'skip-links' => [
        'props' => [
            'links' => 'Extra targets after the main content.',
        ],
    ],
    'slider' => [
        'props' => [
            'name' => 'Field name and id.',
            'label' => 'Visible or accessible name, already translated.',
            'min' => 'Smallest value.',
            'max' => 'Largest value.',
            'step' => 'Step.',
            'value' => 'Current value.',
            'unit' => 'Unit written after the value.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'ticks' => 'Draws end and middle marks.',
        ],
    ],
    'social-links' => [
        'props' => [
            'profiles' => 'Own link list; empty reads the shop profiles.',
            'linkClass' => 'Colour classes of a link.',
        ],
    ],
    'social-icon' => [
        'props' => [
            'network' => 'Network key.',
            'size' => 'Size classes.',
        ],
    ],
    'solution-card' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'summary' => 'Short description.',
            'href' => 'Address the element links to.',
            'linkLabel' => 'Text of the action link.',
            'icon' => 'Heroicon name.',
            'image' => 'Picture address.',
            'alt' => 'Text alternative of the picture.',
            'eyebrow' => 'Line above the title.',
            'items' => 'Outcome bullets.',
            'level' => 'Heading element level; the look does not change.',
        ],
    ],
    'sort-select' => [
        'props' => [
            'name' => 'Query name.',
            'options' => 'Value and label pairs.',
            'selected' => 'Chosen order.',
            'action' => 'Form address.',
            'preserve' => 'Query values kept.',
            'method' => 'Form method.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'auto' => 'Submits on change.',
        ],
    ],
    'spec-table' => [
        'props' => [
            'rows' => 'Label and value rows.',
            'tabular' => 'Row labels whose values take figures of one width.',
        ],
    ],
    'spinner' => [
        'props' => [
            'size' => 'Size classes.',
            'label' => 'Spoken name; empty means decoration.',
        ],
    ],
    'split-button' => [
        'props' => [
            'id' => 'Id of the menu.',
            'label' => 'Visible or accessible name, already translated.',
            'items' => 'Menu items with a link or attributes.',
            'href' => 'Address of the main action.',
            'variant' => 'Button variant.',
            'menuLabel' => 'Name of the chevron button.',
            'type' => 'Button type of the main action.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
        ],
    ],
    'standalone-shell' => [
        'props' => [
            'title' => 'Document title.',
            'withScripts' => 'Loads the scripts.',
        ],
        'slots' => [
            'default' => 'Page body.',
        ],
    ],
    'state-panel' => [
        'props' => [
            'variant' => 'empty, error, success, offline or similar.',
            'size' => 'section or page.',
            'title' => 'Heading.',
            'message' => 'Sentence.',
            'icon' => 'Own icon; false draws none.',
            'tone' => 'Colour role.',
            'level' => 'Heading element level; the look does not change.',
            'retry' => 'Offers a retry.',
            'retryAction' => 'Livewire method that retries.',
            'retrying' => 'Retry in progress.',
            'retryLabel' => 'Text of the retry.',
            'quiet' => 'No live region role.',
            'compact' => 'Page size with a short vertical padding (offline and error pages).',
        ],
        'slots' => [
            'default' => 'Extra content.',
            'primary' => 'Main action.',
            'secondary' => 'Second action.',
        ],
    ],
    'stats' => [
        'props' => [
            'items' => 'Figures with label and value.',
            'title' => 'Heading text, already translated.',
            'countUp' => 'Counts up once the figure is seen.',
            'columns' => 'Columns on wide screens.',
            'level' => 'Heading element level; the look does not change.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
    ],
    'sticky-cta' => [
        'props' => [
            'price' => 'Amount shown.',
            'label' => 'Button text.',
            'href' => 'Address the element links to.',
            'watch' => 'Selectors that hide the bar while visible.',
        ],
    ],
    'stock-alert-form' => [
        'props' => [
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
            'action' => 'Livewire method the form calls.',
            'model' => 'Property holding the email address, also the field id.',
            'sent' => 'Shows the confirmation.',
            'hint' => 'Help text under the field.',
        ],
    ],
    'stock-line' => [
        'props' => [
            'inStock' => 'Stock state.',
            'shippingText' => 'Shipping sentence.',
        ],
    ],
    'store-review-card' => [
        'props' => [
            'review' => 'Review data.',
        ],
    ],
    'structured-list' => [
        'props' => [
            'caption' => 'Name of the list.',
            'rows' => 'Row data.',
            'columns' => 'Column headings; without them a term list.',
            'selectable' => 'One radio per row.',
            'name' => 'Radio name.',
            'selected' => 'Chosen row.',
        ],
    ],
    'subcategory-tiles' => [
        'props' => [
            'categories' => 'Category rows.',
            'label' => 'Accessible name of the navigation; the default names the subcategories.',
            'bare' => 'Drops the page container, so the tiles sit inside another panel.',
        ],
    ],
    'submit-button' => [
        'props' => [
            'id' => 'Required id of the button and its messages.',
            'variant' => 'Button variant.',
            'size' => 'Button size.',
            'target' => 'Livewire method.',
            'hint' => 'Shows the do not press twice sentence.',
            'busyLabel' => 'Text while busy.',
            'describedBy' => 'Extra description id.',
            'slowMessage' => 'Sentence after a long wait.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'loading' => 'Busy state: aria-busy and no second press.',
        ],
        'slots' => [
            'default' => 'Button text.',
        ],
    ],
    'summary-list' => [
        'props' => [
            'rows' => 'Rows of label, value, tone, total and data hook.',
        ],
        'slots' => [
            'default' => 'Further rows of the same shape.',
        ],
    ],
    'support-links' => [
        'props' => [
            'items' => 'Shortcut rows with icon, title, text and href.',
            'title' => 'Heading text, already translated.',
            'columns' => 'Columns on wide screens.',
            'level' => 'Heading element level; the look does not change.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
    ],
    'swatch' => [
        'props' => [
            'label' => 'Spoken name.',
            'color' => 'Colour value.',
            'image' => 'Material picture.',
            'selected' => 'Chosen state.',
            'disabled' => 'Blocked.',
        ],
        'slots' => [
            'default' => 'Caption.',
        ],
    ],
    'switch' => [
        'props' => [
            'name' => 'Field name and id.',
            'label' => 'Visible or accessible name, already translated.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'checked' => 'On state.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'value' => 'Submitted value.',
        ],
    ],
    'tab-bar' => [
        'props' => [
            'items' => 'Tab rows.',
        ],
    ],
    'tab-panel' => [
        'props' => [
            'id' => 'Panel id.',
            'title' => 'Panel heading.',
            'heading' => 'The panel\'s own h2 when it says more than the short tab label (SEO-05c).',
            'open' => 'A folded panel that starts open besides the description.',
        ],
        'slots' => [
            'default' => 'Panel body.',
        ],
    ],
    'need-picker' => [
        'props' => [
            'needs' => 'Each need as id, icon, title, text (or null) and popular; the id names the tab and its panel.',
            'label' => 'Accessible name of the tab list.',
        ],
        'slots' => [],
    ],
    'tabs' => [
        'props' => [
            'tabs' => 'Tab id and label pairs.',
            'initial' => 'First open tab.',
            'folded' => 'Draws folding blocks.',
            'listOnly' => 'Draws only the tab list; the block around it opens the storeTabs scope.',
        ],
        'slots' => [
            'default' => 'Panels.',
        ],
    ],
    'tag' => [
        'props' => [
            'label' => 'Tag text.',
            'variant' => 'Colour role.',
            'size' => 'sm or md.',
            'selectable' => 'Turns it into a toggle.',
            'selected' => 'Toggle state.',
            'dismissible' => 'Can be removed.',
            'removeLabel' => 'Spoken name of the removal.',
        ],
    ],
    'tag-group' => [
        'props' => [
            'label' => 'Name of the set.',
        ],
        'slots' => [
            'default' => 'Tags.',
        ],
    ],
    'team-grid' => [
        'props' => [
            'members' => 'Team member rows.',
            'title' => 'Heading text, already translated.',
            'columns' => 'Columns on wide screens.',
            'level' => 'Heading element level; the look does not change.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
    ],
    'team-member' => [
        'props' => [
            'name' => 'Person name.',
            'role' => 'Role of the person.',
            'bio' => 'Short text.',
            'image' => 'Portrait address.',
            'links' => 'Profile links with label and href.',
            'level' => 'Heading element level; the look does not change.',
            'framed' => 'Draws its own border; off inside a line grid.',
        ],
    ],
    'testimonial' => [
        'props' => [
            'quote' => 'Quoted text.',
            'author' => 'Who said it.',
            'role' => 'Role or place of the author.',
            'avatar' => 'Picture address of the author.',
            'rating' => 'Stars out of five, also written in words.',
            'variant' => 'default or highlighted look.',
            'framed' => 'Draws its own border; off inside a line grid.',
        ],
    ],
    'testimonial-group' => [
        'props' => [
            'items' => 'Testimonial rows.',
            'title' => 'Heading text, already translated.',
            'layout' => 'grid, slider or row.',
            'level' => 'Heading element level; the look does not change.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
    ],
    'textarea' => [
        'props' => [
            'name' => 'Field name and id.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'model' => 'Livewire property.',
            'debounceMs' => 'Update delay.',
        ],
        'slots' => [
            'default' => 'Initial text.',
        ],
    ],
    'time-picker' => [
        'props' => [
            'name' => 'Name of the HH:MM value.',
            'label' => 'Visible or accessible name, already translated.',
            'value' => 'Current value.',
            'step' => 'Minute step.',
            'min' => 'Earliest time.',
            'max' => 'Latest time.',
            'hint' => 'Help text under the control, linked with aria-describedby.',
            'error' => 'Error message; marks the control invalid and links the message.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
            'readonly' => 'Shows the value without letting it change.',
        ],
    ],
    'timeline' => [
        'props' => [
            'items' => 'History entries with year, title and text.',
            'title' => 'Heading text, already translated.',
            'highlightLast' => 'Marks the latest entry.',
            'level' => 'Heading element level; the look does not change.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
    ],
    'title-block' => [
        'props' => [
            'title' => 'Heading text, already translated.',
            'level' => 'Heading element level; the look does not change.',
            'role' => 'display, page, section or card look.',
            'eyebrow' => 'Short line above the heading.',
            'description' => 'Sentence under the heading.',
            'align' => 'start or center.',
            'id' => 'Id of the root element; give each instance its own when the component repeats.',
        ],
        'slots' => [
            'default' => 'Content under the text.',
            'actions' => 'Controls beside the text.',
        ],
    ],
    'toc' => [
        'props' => [
            'target' => 'CSS selector of the article.',
            'levels' => 'Heading levels listed.',
            'title' => 'Heading text, already translated.',
            'minimum' => 'Headings needed before it shows.',
            'headings' => 'Server rows of id, label and level.',
        ],
    ],
    'toggle-button' => [
        'props' => [
            'name' => 'Name of the hidden value field.',
            'label' => 'Visible or accessible name, already translated.',
            'pressed' => 'On state.',
            'icon' => 'Icon when off.',
            'iconOn' => 'Icon when on.',
            'showState' => 'Writes the state word.',
            'disabled' => 'Takes the control out of use with the disabled tokens.',
        ],
    ],
    'toggletip' => [
        'props' => [
            'id' => 'Id of the bubble.',
            'text' => 'Help text.',
            'label' => 'Name of the button.',
            'placement' => 'Side the bubble opens to.',
        ],
        'slots' => [
            'default' => 'Own button content.',
        ],
    ],
    'tooltip' => [
        'props' => [
            'id' => 'Id of the bubble.',
            'text' => 'Hint text.',
            'placement' => 'Side the bubble opens to.',
            'lead' => 'Short bold lead before the hint text.',
            'wide' => 'Makes the bubble as wide as the control it describes (top and bottom only).',
        ],
        'slots' => [
            'default' => 'Trigger element.',
            'visual' => 'A small picture shown before the hint text.',
            'action' => 'A link shown after the hint text.',
        ],
    ],
    'topbar' => [
        'props' => [
            'alternates' => 'Language addresses.',
        ],
    ],
    'tree-view' => [
        'props' => [
            'items' => 'Nested items with label, href and children.',
            'label' => 'Accessible name of the tree.',
            'selected' => 'Key of the current item.',
        ],
    ],
    'trust-badges' => [
        'props' => [
            'items' => 'Badges with icon, label and sentence; empty means the shop set.',
            'layout' => 'row or grid.',
        ],
    ],
    'verified-mark' => [
        'props' => [
            'label' => 'The words beside the seal; Verified buyer when left out.',
            'labelHidden' => 'Keeps the words for assistive technology only.',
        ],
    ],
    'product-review' => [
        'props' => [
            'review' => 'One row of ReviewService::approved(): id, rating, title, body, author, date, reply, photos, locale, choices, edited.',
            'replyAuthor' => 'The name above the shop\'s reply, the brand name from the settings.',
        ],
    ],
    'stars' => [
        'props' => [
            'value' => 'Average rating from 0 to 5; the filled part follows it.',
            'single' => 'Draws one star filled to value out of five (a product card) instead of five stars.',
        ],
    ],
    'unit-price' => [
        'props' => [
            'amount' => 'Amount per unit in minor units.',
            'unit' => 'm2, m or piece.',
            'showBasis' => 'Explains the basis.',
            'quiet' => 'Hides the note on how the price is calculated.',
        ],
    ],
    'unserved-country-contact' => [
        'props' => [
            'channels' => 'Contact channels.',
            'message' => 'Own sentence.',
        ],
    ],
    'update-prompt' => [
        'props' => [
            'name' => 'Sheet name.',
        ],
    ],
    'video-block' => [
        'props' => [
            'block' => 'Video content block.',
        ],
    ],
    'withdrawal-statement' => [
        'props' => [
            'lines' => 'Order lines.',
            'step' => 'First or confirm step.',
            'pieces' => 'Chosen pieces.',
            'number' => 'Order number.',
            'email' => 'Order email.',
        ],
    ],
    'wizard-step' => [
        'props' => [
            'index' => 'Step number.',
            'key' => 'Step key.',
            'title' => 'Step heading.',
            'summary' => 'Closed summary.',
            'valid' => 'Step is complete.',
            'last' => 'Last step.',
            'bare' => 'No heading button; the step stays open from the tablet width and has no Next.',
        ],
        'slots' => [
            'default' => 'Step body.',
            'nav' => 'Extra action placed where Next stands.',
        ],
    ],
    'image-viewer' => [
        'props' => [
            'images' => 'Pictures with url, alt, width and height.',
        ],
    ],
    'zoomable' => [
        'props' => [
            'picture' => 'Picture data.',
            'alt' => 'Text alternative.',
        ],
    ],
];
