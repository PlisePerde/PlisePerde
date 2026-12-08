{{-- The slider block (spec 065 D); further down the page it stands apart from the section above it. --}}
<x-store.home-slider :slider="$block" :lead="$isLead ?? false" @class(['full-bleed', 'mt-section' => $number !== '01', '-mt-stack' => $number === '01']) />
