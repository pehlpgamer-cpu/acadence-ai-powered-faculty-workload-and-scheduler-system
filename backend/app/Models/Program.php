<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ProgramFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Degree program, e.g. code "BSIT", name "BS Information Technology". */
#[Fillable(['code', 'name'])]
#[Table(keyType: 'string', incrementing: false)]
class Program extends Model
{
    /** @use HasFactory<ProgramFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    public function collegeSections(): HasMany
    {
        return $this->hasMany(CollegeSection::class);
    }
}
