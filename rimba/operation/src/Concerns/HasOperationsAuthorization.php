<?php

namespace Rimba\Operation\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Rimba\Operation\Enums\ActionVerb;
use Rimba\Operation\Enums\Isa95Resource;
use Rimba\Operation\Models\Person;
use Rimba\Operation\Models\PersonQualification;
use Rimba\Operation\Policies\OperationsResourcePolicy;

trait HasOperationsAuthorization
{
    public function qualifications(): HasManyThrough
    {
        return $this->hasManyThrough(PersonQualification::class, Person::class, 'user_id', 'person_id');
    }

    public function activeQualifications(): HasManyThrough
    {
        return $this->qualifications()->where(function ($query) {
            $query->whereNull('valid_until')
                ->orWhere('valid_until', '>=', today());
        });
    }

    public function canPerformOperation(
        ActionVerb $verb,
        Isa95Resource $resource,
        ?Model $anchor = null
    ): bool {
        return app(OperationsResourcePolicy::class)
            ->authorizeAction($this, $verb, $resource, $anchor);
    }
}
