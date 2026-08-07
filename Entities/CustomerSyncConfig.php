<?php

namespace Modules\CustomerSync\Entities;

use Illuminate\Database\Eloquent\Model;

class CustomerSyncConfig extends Model
{
    protected $table = 'customer_sync_configs';

    protected $guarded = [];

    protected $casts = [
        'is_active'          => 'boolean',
        'overwrite_existing' => 'boolean',
        'field_mapping'      => 'array',
    ];
}
