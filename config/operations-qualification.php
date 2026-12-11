<?php

use Rimba\Operation\Models\Person;

return [
    'table_prefix' => 'oq_',
    'default_passing_score' => 80,
    'expiring_soon_days' => 30,
    'activity_log_name' => 'operations_qualification',
    'person_model' => Person::class,
    'person_user_column' => 'user_id',
];
