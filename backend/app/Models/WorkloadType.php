<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['type'])]
#[Table(keyType: 'string', incrementing: false)]
class WorkloadType extends Model
{
    /** @use HasFactory<\Database\Factories\WorkloadTypeFactory> */
    use SoftDeletes, HasFactory, HasUuids;

    public function workloadSchedules(): HasMany
    {
        return $this->hasMany(WorkloadSchedule::class);
    }
}