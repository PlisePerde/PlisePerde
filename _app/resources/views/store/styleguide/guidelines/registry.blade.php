@php
    $statusBadge = ['stable' => 'cart-discount', 'beta' => 'new', 'experimental' => 'made-to-measure', 'deprecated' => 'sale'];
    $statusCounts = $components->counts();
    $groups = $components->byCategory();
    $governance = $components->governance();
    $total = array_sum($statusCounts);
    $daciColumns = ['role' => 'Role', 'who' => 'Who', 'duty' => 'Duty'];
    $versionColumns = ['change' => 'Change', 'rule' => 'Rule'];
    $versionRows = [
        ['change' => 'Major', 'rule' => $governance['versioning'][1] ?? ''],
        ['change' => 'Minor', 'rule' => $governance['versioning'][2] ?? ''],
        ['change' => 'Patch', 'rule' => $governance['versioning'][3] ?? ''],
    ];
    $openColumns = ['item' => 'Open item', 'reason' => 'Reason'];
@endphp

<div class="flex flex-col gap-12" data-guidelines-registry>
    <section class="flex flex-col gap-4" aria-labelledby="registry-intro">
        <x-store.section-heading number="R1" eyebrow="Registry" title="Component registry" />
        <p id="registry-intro" class="max-w-prose text-gray-700">Every storefront component has a registry entry in <code class="tabular-nums">config/design-system.php</code>: status, the version it first shipped in, its parts, when to use it and when not to, and the accessibility contract. Design system version {{ $components->version() }}.</p>
        <p><x-store.link class="tabular-nums text-sm underline" :href="route('store.styleguide.tokens')" download="tokens.json" data-tokens-download>Download tokens.json (W3C DTCG)</x-store.link></p>

        <div class="specimens">
            <h3 class="heading-card">Status legend</h3>
            <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4" data-registry-legend>
                @foreach ($components->statuses() as $status => $meaning)
                    <div class="flex flex-col gap-2 border border-gray-200 p-3">
                        <dt class="flex items-center gap-2"><x-store.badge :variant="$statusBadge[$status] ?? 'new'">{{ $status }}</x-store.badge><span class="tabular-nums text-sm" data-registry-count="{{ $status }}">{{ $statusCounts[$status] ?? 0 }}</span></dt>
                        <dd class="text-sm text-gray-700">{{ $meaning }}</dd>
                    </div>
                @endforeach
            </dl>
            <p class="text-sm text-gray-700">{{ $total }} components in total.</p>
        </div>

        <nav aria-label="Registry categories" class="flex flex-wrap gap-2" data-registry-nav>
            @foreach ($groups as $category => $entries)
                <x-store.link class="tap inline-flex items-center border border-border px-3 text-sm underline" href="#registry-{{ \Illuminate\Support\Str::slug($category) }}">{{ $category }} ({{ count($entries) }})</x-store.link>
            @endforeach
        </nav>
    </section>

    @foreach ($groups as $category => $entries)
        <section class="flex flex-col gap-4" id="registry-{{ \Illuminate\Support\Str::slug($category) }}" aria-labelledby="registry-{{ \Illuminate\Support\Str::slug($category) }}-title" data-registry-category="{{ $category }}">
            <h3 id="registry-{{ \Illuminate\Support\Str::slug($category) }}-title" class="heading-card">{{ $category }}</h3>
            <ul class="flex flex-col" role="list">
                @foreach ($entries as $entry)
                    <li id="sg-c-{{ $entry->name }}" class="sg-entry flex min-w-0 flex-col gap-3 border border-gray-200 p-4 [&:not(:first-child)]:border-t-0" data-registry-entry="{{ $entry->name }}">
                        <div class="flex flex-wrap items-center gap-3">
                            <h4 class="min-w-0 break-all tabular-nums text-base">{{ $entry->tag() }}</h4>
                            <x-store.badge :variant="$statusBadge[$entry->status] ?? 'new'">{{ $entry->status }}</x-store.badge>
                            <span class="tabular-nums text-xs text-gray-600">since {{ $entry->since }}</span>
                        </div>
                        <ul class="flex flex-wrap gap-2" role="list" aria-label="Anatomy of {{ $entry->name }}">
                            @foreach ($entry->anatomy as $part)
                                <li class="border border-gray-200 px-2 py-1 tabular-nums text-xs text-gray-700">{{ $part }}</li>
                            @endforeach
                        </ul>
                        <dl class="grid gap-3 text-sm lg:grid-cols-3">
                            <div><dt class="mono-label text-success">Use when</dt><dd class="text-gray-700">{{ $entry->useWhen }}</dd></div>
                            <div><dt class="mono-label text-danger">Avoid when</dt><dd class="text-gray-700">{{ $entry->avoidWhen }}</dd></div>
                            <div class="min-w-0"><dt class="mono-label">Accessibility</dt><dd class="wrap-anywhere text-gray-700">{{ $entry->a11y }}</dd></div>
                        </dl>
                        @if ($entry->related !== [])
                            <p class="text-sm text-gray-700"><span class="mono-label">Related</span> {{ implode(', ', $entry->related) }}</p>
                        @endif
                        @if ($entry->noSpecimen !== null)
                            <p class="type-caption" data-registry-no-specimen><span class="font-medium" lang="{{ str_replace('_', '-', app()->getLocale()) }}">{{ __('ds2_catalog.no_specimen') }}:</span> {{ $entry->noSpecimen }}</p>
                        @endif
                        @if ($entry->noLongSpecimen !== null)
                            <p class="type-caption" data-registry-no-long-specimen><span class="font-medium" lang="{{ str_replace('_', '-', app()->getLocale()) }}">{{ __('ds2_catalog.no_long_specimen') }}:</span> {{ $entry->noLongSpecimen }}</p>
                        @endif
                        @include('store.styleguide.catalog.signature')
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach

    <section class="flex flex-col gap-6" aria-labelledby="governance-intro">
        <x-store.section-heading number="R2" eyebrow="Governance" title="Governance" />
        <p id="governance-intro" class="max-w-prose text-gray-700">How a component is proposed, built, reviewed, released and retired.</p>

        <div class="flex flex-col gap-3" data-governance-flow>
            <h3 class="heading-card">Contribution flow</h3>
            <ol class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($governance['flow'] ?? [] as $step)
                    <li class="flex flex-col gap-1 border border-gray-200 p-3"><span class="mono-label">{{ $loop->iteration }}. {{ $step['step'] }}</span><span class="text-sm text-gray-700">{{ $step['detail'] }}</span></li>
                @endforeach
            </ol>
        </div>

        <div class="flex flex-col gap-3" data-governance-daci>
            <h3 class="heading-card">Roles (DACI)</h3>
            <x-store.data-table caption="DACI roles" :columns="$daciColumns" :rows="$governance['daci'] ?? []" />
        </div>

        <div class="flex flex-col gap-3" data-governance-dod>
            <h3 class="heading-card">Definition of done for a component</h3>
            <ul class="flex flex-col gap-2" role="list">
                @foreach ($governance['definition_of_done'] ?? [] as $item)
                    <li class="flex items-start gap-2 text-gray-700"><x-store.icon name="check" size="size-4" /><span>{{ $item }}</span></li>
                @endforeach
            </ul>
        </div>

        <div class="flex flex-col gap-3" data-governance-versioning>
            <h3 class="heading-card">Versioning policy</h3>
            <p class="max-w-prose text-gray-700">{{ $governance['versioning'][0] ?? '' }}</p>
            <x-store.data-table caption="Version increments" :columns="$versionColumns" :rows="$versionRows" />
            <p class="max-w-prose text-gray-700">{{ $governance['versioning'][4] ?? '' }}</p>
        </div>

        <div class="flex flex-col gap-3" data-governance-deprecation>
            <h3 class="heading-card">Deprecation policy</h3>
            <ol class="flex flex-col gap-2">
                @foreach ($governance['deprecation'] ?? [] as $rule)
                    <li class="text-gray-700">{{ $loop->iteration }}. {{ $rule }}</li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="flex flex-col gap-4" aria-labelledby="changelog-title" data-design-changelog>
        <x-store.section-heading number="R3" eyebrow="Changelog" title="Design system changelog" />
        <h3 id="changelog-title" class="sr-only">Releases</h3>
        <ol class="flex flex-col">
            @foreach ($components->changelog() as $release)
                <li class="flex flex-col gap-2 border border-gray-200 p-4 [&:not(:first-child)]:border-t-0" data-release="{{ $release['version'] }}">
                    <p class="flex flex-wrap items-center gap-3"><span class="tabular-nums text-base">{{ $release['version'] }}</span><time class="tabular-nums text-xs text-gray-600" datetime="{{ $release['date'] }}">{{ $release['date'] }}</time></p>
                    @foreach (['added' => 'Added', 'changed' => 'Changed', 'deprecated' => 'Deprecated', 'removed' => 'Removed', 'fixed' => 'Fixed', 'migration' => 'Migration'] as $kind => $kindLabel)
                        @if (! empty($release[$kind]))
                            <div class="flex flex-col gap-1">
                                <span class="mono-label">{{ $kindLabel }}</span>
                                <ul class="flex list-disc flex-col gap-1 ps-5 text-sm text-gray-700">
                                    @foreach ($release[$kind] as $line)
                                        <li>{{ $line }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @endforeach
                </li>
            @endforeach
        </ol>
    </section>

    <section class="flex flex-col gap-4" aria-labelledby="roadmap-intro" data-registry-roadmap>
        <x-store.section-heading number="R4" eyebrow="Roadmap" title="Not covered by code" />
        <p id="roadmap-intro" class="max-w-prose text-gray-700">These items are open on purpose. Each needs a person, a device or a decision of the owner.</p>
        <x-store.data-table caption="Open items" :columns="$openColumns" :rows="$components->openItems()" />
    </section>
</div>
