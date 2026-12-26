<?php

return [
    'url' => env('JOBTRACK_AI_URL'),
    'key' => env('JOBTRACK_AI_KEY'),
    'model' => env('JOBTRACK_AI_MODEL'),
    'free' => (int) env('JOBTRACK_AI_FREE_LIMIT', 0),
    'pro' => (int) env('JOBTRACK_AI_PRO_LIMIT', 0),
];
