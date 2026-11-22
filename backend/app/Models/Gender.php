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

#[Fillable(['gender'])]
#[Table(keyType: 'string', incrementing: false)]
class Gender extends Model
{
    /** @use HasFactory<\Database\Factories\GenderFactory> */
    use SoftDeletes, HasFactory, HasUuids;

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
