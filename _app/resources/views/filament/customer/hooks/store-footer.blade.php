<x-store.footer />
<x-store.language-layer />
@php
    $shellCategories = app(\App\Services\Store\StoreMenu::class)->categories(50);
    $shellTabs = app(\App\Services\Store\ShellTabs::class)->for('account', array_slice($shellCategories, 0, 1), app(\App\Services\Cart\CurrentCart::class)->count());
@endphp
{{-- The phone shell of the shop stands under the account pages too (spec 076, ADR-0767). --}}
@if ($shellCategories !== [])
    <x-store.category-sheet :name="\App\Services\Store\ShellTabs::CATEGORY_SHEET" :categories="$shellCategories" />
@endif
<x-store.tab-bar :items="$shellTabs" />
<x-store.install-prompt />
<div hidden data-app-agent="{{ config('app_shell.agent_token') }}" data-install-dismiss-days="{{ app(\App\Settings\AppearanceSettings::class)->install_prompt_dismiss_days }}" @unless (app(\App\Settings\AppearanceSettings::class)->tv_mode_enabled) data-tv-off @endunless></div>
@include('partials.app-status')
