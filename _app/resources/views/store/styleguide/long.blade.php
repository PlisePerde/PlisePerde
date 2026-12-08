@php
    // The languages of the specimen texts below, not of the shop.
    $german = 'de';
    $dutch = 'nl';
    $money = static fn (int $minor): \App\ValueObjects\Money => \App\ValueObjects\Money::ofMinor($minor, $price->currencyCode, $price->exponent);
    // Seven digits before the decimals, in minor units.
    $big = $money(123456789);
    $bigBefore = $money(234567890);
    $long = [
        'title' => 'Maßanfertigungsplisseejalousie mit Verdunkelungsbeschichtung für Dachflächenfenster',
        'word' => 'Sonnenschutzverdunkelungsrollobefestigungsschraubensortiment',
        'code' => 'PLISE-DIMOUT-ANTHRACITE-W2400-H3000-MOTOR-LEFT-000000000000000001',
        'label' => 'Verduisterende plisségordijnen op maat voor dakkapelvensters',
        'text' => 'Wij maken elk plisségordijn op maat, inclusief bevestigingsmaterialen, montage-instructies en kinderveiligheidsvoorzieningen voor schuifpuiverduistering.',
        'name' => 'Dr. Friederike-Charlotte Oberschulze-Wiedenbrück',
        'email' => 'friederike-charlotte.oberschulze-wiedenbrueck@beispiel-sonnenschutz.example',
        'error' => 'Bitte geben Sie eine Fensterbreitenabmessung zwischen 20 und 240 Zentimetern ein.',
    ];
    $link = ['label' => $long['label'], 'url' => '#main'];
    $act = ['label' => $long['label'], 'href' => '#main'];
    $options = ['a' => $long['title'], 'b' => $long['code'], 'c' => 'Weiß'];
@endphp

<p class="max-w-prose type-body">Every component with German or Dutch compound words, a {{ strlen($long['code']) }} character code without a space and a seven digit amount, in a box 320 px wide. A box that scrolls sideways, clips a word or pushes its neighbour is a defect of the component.</p>

<div class="sg-long-grid" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
@include('store.styleguide.long.forms')
@include('store.styleguide.long.commerce')
@include('store.styleguide.long.content')
@include('store.styleguide.long.corporate')
@include('store.styleguide.long.feedback')
@include('store.styleguide.long.shell')
</div>
