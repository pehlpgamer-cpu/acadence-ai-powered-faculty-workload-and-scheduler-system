<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\FacultyDesignationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name'])]
final class FacultyDesignation extends Model
{
    /** @use HasFactory<FacultyDesignationFactory> */
    use HasFactory, HasUuids, SoftDeletes;
}
