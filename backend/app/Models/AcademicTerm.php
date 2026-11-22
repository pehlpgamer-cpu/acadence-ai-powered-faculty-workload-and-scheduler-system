<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AcademicTermStatus;
use Database\Factories\AcademicTermFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * status and archived_at are not fillable: only archive()/reopen() change them.
 */
#[Fillable(['academic_year', 'semester', 'start_date', 'end_date'])]
#[Table(keyType: 'string', incrementing: false)]
class AcademicTerm extends Model
{
    /** @use HasFactory<AcademicTermFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected $attributes = [
        'status' => 'active',
    ];

    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'status' => AcademicTermStatus::class,
            'archived_at' => 'datetime',
        ];
    }

    public function workloadSchedules(): HasMany
    {
        return $this->hasMany(WorkloadSchedule::class);
    }

    /** Printed form for exports, e.g. "1st Semester, A.Y. 2026-2027". */
    public function displayName(): string
    {
        $semester = match ($this->semester) {
            1 => '1st Semester',
            2 => '2nd Semester',
            3 => 'Summer',
            default => "Semester {$this->semester}",
        };

        return "{$semester}, A.Y. {$this->academic_year}";
    }

    public function isArchived(): bool
    {
        return $this->status === AcademicTermStatus::Archived;
    }

    public function archive(): void
    {
        $this->forceFill([
            'status' => AcademicTermStatus::Archived,
            'archived_at' => now(),
        ])->save();
    }

    public function reopen(): void
    {
        $this->forceFill([
            'status' => AcademicTermStatus::Active,
            'archived_at' => null,
        ])->save();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', AcademicTermStatus::Active);
    }
}
