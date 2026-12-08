@php
    $accountLabel = (string) __('admin.navigation.groups.account');
@endphp

{{-- The account group starts folded. Filament only prepares the first state of the groups in its own list, so this one is folded once here; the person's choice is then remembered like any group. --}}
<nav
    class="fi-menu-pinned"
    aria-label="{{ __('admin.menu.pinned') }}"
    x-data
    x-init="
        if (! localStorage.getItem('admin-menu:account-folded')) {
            $store.sidebar.collapseGroup(@js($accountLabel))
            localStorage.setItem('admin-menu:account-folded', '1')
        }
    "
>
    <ul class="fi-sidebar-nav-groups">
        @foreach ($groups as $group)
            <x-filament-panels::sidebar.group
                :active="$group->isActive()"
                :collapsible="$group->isCollapsible()"
                :items="$group->getItems()"
                :label="$group->getLabel()"
            />
        @endforeach
    </ul>
</nav>
