<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CollegeSectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'academic_term_id',
    'program_id',
    'curriculum_version_id',
    'student_quantity',
    'section_number',
    'section_code',
    'college_year',
])]
#[Table(keyType: 'string', incrementing: false)]
class CollegeSection extends Model
{
    /** @use HasFactory<CollegeSectionFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /** @var list<string> */
    protected $appends = ['label'];

    protected function casts(): array
    {
        return [
            'student_quantity' => 'integer',
            'section_number' => 'integer',
            'college_year' => 'integer',
        ];
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function curriculumVersion(): BelongsTo
    {
        return $this->belongsTo(CurriculumVersion::class);
    }

    public function offerings(): HasMany
    {
        return $this->hasMany(CourseOffering::class);
    }

    /**
     * Display label such as "BSIT 3-F3". Falls back to section_number for rows
     * created before section codes existed. Eager load `program` to avoid N+1.
     */
    protected function label(): Attribute
    {
        return Attribute::get(fn (): string => trim(sprintf(
            '%s %d-%s',
            $this->program?->code ?? '',
            $this->college_year,
            $this->section_code ?? $this->section_number,
        )));
    }
}
