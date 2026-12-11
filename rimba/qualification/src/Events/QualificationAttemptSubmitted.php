<?php

namespace Rimba\Qualification\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Rimba\Qualification\Models\QualificationAttempt;

class QualificationAttemptSubmitted
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public QualificationAttempt $attempt
    ) {}
}
