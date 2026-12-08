@php
    $scales = app(\App\Services\Store\Preview\TokenScales::class);
    $tokenValue = static fn (string $name): string => $scales->label((string) (app(\App\Services\Store\DesignTokens::class)->all()[$name] ?? ''));
    $utilityRows = [];
    foreach ([['container-page', 'Page width, '.$tokenValue('--container-page').' (--container-page), centred with gutters'], ['section-space', 'Vertical space between page sections (--spacing-section)'], ['blueprint', 'Grid background, fine'], ['blueprint-lg', 'Grid background, wide'], ['card-grid', 'The space between cards (--spacing-grid-gap), no lines'], ['card-tile', 'Flat tint of a card of words'], ['group-rule', 'Rule above a group'], ['selected-underline', 'Selected state underline'], ['rating-bar', 'Progress bar for review counts'], ['tap', 'Minimum touch height, '.$tokenValue('--spacing-tap').' (--spacing-tap), and press feedback'], ['control', 'One look of a field'], ['type-*', 'Text roles, listed in the Tokens tab'], ['pt-safe / pb-safe', 'Safe-area padding for the installed app']] as [$utility, $use]) {
        $utilityRows[] = ['utility' => $utility, 'use' => $use];
    }
    $utilityColumns = ['utility' => 'Utility', 'use' => 'Use'];
    $tabular = ['utility'];
@endphp

<div class="specimen-groups" data-styleguide-foundations>
    <div class="flex flex-col gap-4">
        <h3 class="heading-card">Layout utilities</h3>
        <x-store.data-table caption="Utilities" :columns="$utilityColumns" :rows="$utilityRows" :tabular="$tabular" />
    </div>

    <div class="flex flex-col gap-4">
        <h3 class="heading-card">Backgrounds and card grids</h3>
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
            <div class="blueprint h-28 border border-gray-200"></div>
            <div class="blueprint-lg relative h-28 border border-gray-200"></div>
            <div class="card-grid grid h-28 grid-cols-3"><span class="card-tile p-2 tabular-nums text-xs">1</span><span class="card-tile p-2 tabular-nums text-xs">2</span><span class="card-tile p-2 tabular-nums text-xs">3</span></div>
        </div>
        <progress class="rating-bar w-full max-w-xs" max="10" value="7" aria-hidden="true"></progress>
    </div>

    <div class="flex flex-col gap-4">
        <h3 class="heading-card">Rich text (blog, legal pages, product description)</h3>
        <div class="rich-text max-w-prose">
            <h2>Second level heading</h2>
            <p>A paragraph of body text with a <x-store.link href="#main">link</x-store.link>, <strong>strong text</strong> and <em>emphasis</em> to check the 14px reading size.</p>
            <h3>Third level heading</h3>
            <ul><li>First list item</li><li>Second list item</li></ul>
            <ol><li>First step</li><li>Second step</li></ol>
            <blockquote>A quotation set apart from the text.</blockquote>
        </div>
    </div>

    <div class="flex flex-col gap-4">
        <h3 class="heading-card">Icons in use ({{ count($icons) }})</h3>
        <ul class="grid grid-cols-3 gap-3 sm:grid-cols-5 lg:grid-cols-8">
            @foreach ($icons as $icon)
                <li class="flex flex-col items-center gap-2 border border-gray-200 p-3"><x-store.icon :name="$icon" size="lg" /><span class="break-all text-center tabular-nums text-xs text-gray-600">{{ $icon }}</span></li>
            @endforeach
        </ul>
    </div>

    <div class="flex flex-col gap-4">
        <h3 class="heading-card">Livewire components ({{ count($livewireComponents) }})</h3>
        <p class="max-w-prose text-gray-700">Each component opens on a page of its own in a new tab, drawn from sample data that is rolled back afterwards; actions that save data are not meant to be pressed here.</p>
        <ul class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($livewireComponents as $livewireName)
                <li class="min-w-0 border border-gray-200"><x-store.link :href="'/_styleguide/livewire/'.$livewireName.'/'" target="_blank" rel="noopener" class="tap flex items-center justify-between gap-3 px-3 hover:bg-gray-50"><span class="min-w-0 break-all tabular-nums text-xs">{{ $livewireName }}</span><x-store.icon name="arrow-top-right-on-square" size="sm" class="text-gray-500" /></x-store.link></li>
            @endforeach
        </ul>
    </div>
</div>
