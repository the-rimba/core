<?php

namespace Rimba\Operation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Rimba\Operation\Enums\OperationalDomain;
use Rimba\Operation\Enums\RoleTier;

class JobRole extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'tier',
        'domain',
        'anchor_type',
        'description',
        'operations_role_id',
        'hierarchy_scope_id',
    ];

    protected function casts(): array
    {
        return [
            'tier' => RoleTier::class,
            'domain' => OperationalDomain::class,
        ];
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(PersonQualification::class);
    }
}
