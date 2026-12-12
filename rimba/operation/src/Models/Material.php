<?php

namespace Rimba\Operation\Models;

use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $guarded = [];

    protected $casts = [
        'lot_tracked' => 'boolean',
    ];
}
