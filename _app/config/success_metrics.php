<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Success metrics (T-5.1.02, ADR-0061)
|--------------------------------------------------------------------------
| Technical targets are Google's "good" thresholds at the 75th percentile of real visitors; they are the official goals.
| Business and SEO goals are relative: a month must not fall below the median of the three months before it, so no
| invented absolute number sits in the code (VIS-09). Absolute goals replace `relative_window_months` after a year of data.
*/

return [
    'web_vitals_p75' => [
        'LCP' => 2500,
        'INP' => 200,
        // CLS is stored in thousandths (WebVitalsRecorder).
        'CLS' => 100,
    ],
    'relative_window_months' => 3,
    'top_zero_result_queries' => 10,
    'report_directory' => 'reports/monthly',
];
