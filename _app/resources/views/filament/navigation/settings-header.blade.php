<div class="fi-menu-header fi-menu-settings-header">
    <ul class="fi-sidebar-nav-groups">
        <x-filament-panels::sidebar.group
            :items="[
                \Filament\Navigation\NavigationItem::make(__('admin.menu.back'))
                    ->icon(\Filament\Support\Icons\Heroicon::OutlinedArrowLeft)
                    ->url(\App\Filament\Pages\Dashboard::getUrl()),
            ]"
        />
    </ul>

    @include('filament.navigation.menu-search', ['placeholder' => __('admin.menu.search'), 'emptyText' => __('admin.menu.search_empty')])
</div>
