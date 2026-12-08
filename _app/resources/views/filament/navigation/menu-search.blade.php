{{-- Filters the links of the menu on screen in the browser; it searches no records and sends no request. --}}
<div
    class="fi-menu-search"
    x-show="$store.sidebar.isOpen"
    x-data="{
        empty: false,
        folded: null,
        refold: null,
        // Filament folds one group at a time; the switch folds or opens every named group of the menu on screen, in Filament's own sidebar store.
        labels() {
            return Array.from(this.$root.closest('nav').querySelectorAll('.fi-sidebar-group.fi-collapsible'))
                .map((group) => group.dataset.groupLabel)
                .filter(Boolean)
        },
        allOpen() {
            const folded = this.$store.sidebar.collapsedGroups ?? []

            return this.labels().every((label) => ! folded.includes(label))
        },
        toggleAll(open) {
            const mine = this.labels()
            const folded = this.$store.sidebar.collapsedGroups ?? []

            this.$store.sidebar.collapsedGroups = open
                ? folded.filter((label) => ! mine.includes(label))
                : Array.from(new Set(folded.concat(mine)))
        },
        filter(term) {
            const needle = term.trim().toLocaleLowerCase('tr')
            const header = this.$root.closest('.fi-menu-header')
            let found = 0

            // While searching every group is open, so a match is never hidden in a folded group; the folding comes back after.
            // It comes back a moment later: closing and reopening within the fold animation would leave groups stuck shut.
            clearTimeout(this.refold)

            if (needle !== '' && this.folded === null) {
                this.folded = Array.from(this.$store.sidebar.collapsedGroups ?? [])
                this.$store.sidebar.collapsedGroups = []
            } else if (needle === '' && this.folded !== null) {
                this.refold = setTimeout(() => {
                    this.$store.sidebar.collapsedGroups = this.folded
                    this.folded = null
                }, 400)
            }

            this.$root.closest('.fi-main-sidebar').querySelectorAll('.fi-sidebar-group[data-group-label]').forEach((group) => {
                if (header.contains(group)) {
                    return
                }

                let shown = 0

                group.querySelectorAll('.fi-sidebar-item').forEach((item) => {
                    const words = `${item.textContent} ${item.dataset.menuKeywords ?? ''}`.toLocaleLowerCase('tr')
                    const match = needle === '' || words.includes(needle)

                    item.hidden = ! match
                    shown += match ? 1 : 0
                })

                group.hidden = shown === 0
                found += shown
            })

            this.empty = found === 0
        },
    }"
>
    <div class="fi-menu-search-row">
        <x-filament::input.wrapper :prefix-icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass">
            <x-filament::input
                type="search"
                :placeholder="$placeholder"
                :aria-label="$placeholder"
                autocomplete="off"
                x-on:input="filter($event.target.value)"
                x-on:keydown.escape="$event.target.value = ''; filter('')"
            />
        </x-filament::input.wrapper>

        <label class="fi-menu-fold-switch" title="{{ __('admin.menu.fold_all') }}">
            <input
                type="checkbox"
                role="switch"
                class="peer sr-only"
                aria-label="{{ __('admin.menu.fold_all') }}"
                data-menu-fold
                x-bind:checked="allOpen()"
                x-on:change="toggleAll($event.target.checked)"
            >
            <span
                aria-hidden="true"
                class="relative block h-6 w-11 shrink-0 border border-gray-500 bg-white after:absolute after:start-0.75 after:top-0.75 after:size-4 after:bg-gray-900 after:content-[''] motion-safe:after:transition-transform peer-checked:bg-gray-900 peer-checked:after:translate-x-5 peer-checked:after:bg-white peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary-600 rtl:peer-checked:after:-translate-x-5 dark:border-gray-400 dark:bg-gray-900 dark:after:bg-white dark:peer-checked:bg-white dark:peer-checked:after:bg-gray-900"
            ></span>
        </label>
    </div>

    <p class="fi-menu-search-empty" role="status" x-show="empty" x-cloak>{{ $emptyText }}</p>
</div>
