<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['student_quantity', 'section_number', 'college_year'])]
#[Table(keyType: 'string', incrementing: false)]
class CollegeSection extends Model
{
    /** @use HasFactory<\Database\Factories\CollegeSectionFactory> */
    use SoftDeletes, HasFactory, HasUuids;
}
