<?php

return [
    'table_prefix' => 'oq_',
    'default_passing_score' => 80,
    'expiring_soon_days' => 30,
    'activity_log_name' => 'operations_qualification',
    'person_model' => env('RIMBA_PERSON_MODEL', 'App\\Models\\User'),
];
