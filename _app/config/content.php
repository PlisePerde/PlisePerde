<?php

declare(strict_types=1);

return [
    /* A scheduled page or post that is published this many minutes after its time raises a warning in the log (the scheduler lags). */
    'schedule_lag_warning_minutes' => 10,

    /* Longest author biography per language, in characters. */
    'author_bio_max_length' => 600,

    // The seeded child safety page per language; the product page links to it once it is published (H-03).
    'child_safety_page' => ['tr' => 'cocuk-guvenligi', 'en' => 'child-safety', 'de' => 'kindersicherheit', 'fr' => 'securite-des-enfants', 'nl' => 'kindveiligheid'],

    // Words of environmental and energy claims per language. A product text that uses one is flagged to the editor, who must
    // hold the proof (H-06, Directive (EU) 2024/825). Matching ignores case and accents and also takes word endings.
    'claim_terms' => [
        'tr' => ['çevre dostu', 'doğa dostu', 'ekolojik', 'sürdürülebilir', 'karbon nötr', 'enerji tasarruf', 'yalıtım sağlar'],
        'en' => ['eco-friendly', 'environmentally friendly', 'sustainable', 'carbon neutral', 'climate neutral', 'energy saving', 'saves energy', 'insulat'],
        'de' => ['umweltfreundlich', 'nachhaltig', 'klimaneutral', 'energiespar', 'spart energie', 'wärmedämm'],
        'fr' => ['écologique', 'respectueux de l’environnement', 'durable', 'neutre en carbone', 'économie d’énergie', 'isolant'],
        'nl' => ['milieuvriendelijk', 'duurzaam', 'klimaatneutraal', 'energiebesparend', 'bespaart energie', 'isolerend'],
    ],
];
