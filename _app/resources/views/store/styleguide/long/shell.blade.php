@php
    $longMenu = [['label' => $long['title'], 'url' => '#main', 'active' => true], ['label' => $long['word'], 'url' => '#main']];
    $longWide = ['label' => $long['word'], 'url' => '#main', 'picture' => null, 'children' => [['label' => $long['title'], 'url' => '#main'], ['label' => $long['code'], 'url' => '#main']]];
    $longTabs = [['url' => '#main', 'icon' => 'home', 'label' => $long['word'], 'active' => true], ['url' => '#main', 'icon' => 'shopping-bag', 'label' => $long['title'], 'badge' => 1234567]];
    $sgShellColumns = [['title' => $long['word'], 'links' => [['label' => $long['title'], 'url' => '#main'], ['label' => $long['code'], 'url' => '#main']]]];
    $sgShellLegalLinks = [['label' => $long['title'], 'url' => '#main']];
    $sgShellLinks = [['target' => 'main', 'label' => $long['title']]];
@endphp
<div class="sg-long" data-specimen="long" data-specimen-of="announcement-bar" id="sg-l-announcement-bar" lang="{{ $german }}">
    <x-store.announcement-bar :left="$long['title'].PHP_EOL.$long['code']" href="#main" phone="+49 000 000 000 000" phone-e164="+49000000000000" :dismissible="true" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="topbar" id="sg-l-topbar">
    <x-store.topbar />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="app-bar" id="sg-l-app-bar" data-contain lang="{{ $german }}">
    <x-store.app-bar :title="$long['title'].' '.$long['code']" back-url="#main" :cart-count="99" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="header" id="sg-l-header" lang="{{ $german }}">
    <x-store.header :menu="$longMenu" :cart-count="1234567" :minimal="true" class="block!" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="footer" id="sg-l-footer" lang="{{ $german }}">
    <x-store.footer :columns="$sgShellColumns" :legal-links="$sgShellLegalLinks" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="tab-bar" id="sg-l-tab-bar" data-contain lang="{{ $german }}">
    <x-store.tab-bar :items="$longTabs" class="static!" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="shell-menu" id="sg-l-shell-menu" lang="{{ $german }}">
    <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-shell-menu')">{{ $long['title'] }}</x-store.button>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="mega-panel" id="sg-l-mega-panel" data-contain lang="{{ $german }}">
    <div class="relative h-64" x-data="{ open: true }"><x-store.mega-panel :item="$longWide" class="block!" /></div>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="flag" id="sg-l-flag">
    <x-store.flag :tag="$german" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="currency-choices" id="sg-l-currency-choices">
    <x-store.currency-choices :choices="app(\App\Services\Regions\CurrencyChoices::class)->options()" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="language-layer" id="sg-l-language-layer" data-contain>
    <x-store.language-layer />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="locale-menu" id="sg-l-locale-menu">
    <x-store.locale-menu />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="language-switcher" id="sg-l-language-switcher">
    <x-store.language-switcher />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="locale-suggestion" id="sg-l-locale-suggestion" lang="{{ $german }}">
    <x-store.locale-suggestion />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="skip-links" id="sg-l-skip-links" lang="{{ $german }}">
    <x-store.skip-links :links="$sgShellLinks" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="back-to-top" id="sg-l-back-to-top" data-contain>
    <x-store.back-to-top />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="brand-mark" id="sg-l-brand-mark">
    <x-store.brand-mark />
</div>
