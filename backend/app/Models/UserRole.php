<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'role_id'])]
#[Table(keyType: 'string', incrementing: false)]
class UserRole extends Pivot
{
    use SoftDeletes, HasUuids;
}