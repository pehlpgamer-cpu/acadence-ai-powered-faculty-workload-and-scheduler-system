<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'first_name', 'middle_name', 'last_name', 'major', 'birth_date',
    'gender_id', 'workload_hours', 'overload_priority', 'approved_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, HasUuids, Notifiable, SoftDeletes;

    /**
     * Spatie permission namespace. Every role and permission lives in "web",
     * even though API routes authenticate with auth:sanctum.
     */
    protected string $guard_name = 'web';

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function getDefaultGuardName(): string
    {
        return $this->guard_name;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            if (filled($user->first_name) && filled($user->last_name)) {
                $user->name = implode(' ', array_filter([$user->first_name, $user->middle_name, $user->last_name]));
            }
        });
    }

    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        if ($field === null) {
            if (\Illuminate\Support\Str::isUuid($value)) {
                $field = 'public_id';
            } elseif (! ctype_digit((string) $value)) {
                return $query->whereRaw('1 = 0');
            }
        }

        return parent::resolveRouteBindingQuery($query, $value, $field);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birth_date' => 'date:Y-m-d',
            'approved_at' => 'datetime',
            'workload_hours' => 'integer',
            'overload_priority' => 'integer',
        ];
    }
}

// <?php

// namespace App\Models;

// use Illuminate\Database\Eloquent\Attributes\Fillable;
// use Illuminate\Database\Eloquent\Attributes\Table;
// use Illuminate\Database\Eloquent\Concerns\HasUuids;
// use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Illuminate\Database\Eloquent\Relations\BelongsTo;
// use Illuminate\Database\Eloquent\Relations\BelongsToMany;
// use Illuminate\Database\Eloquent\Relations\HasMany;
// use Illuminate\Foundation\Auth\User as Authenticatable;

// #[Fillable([
//     'email',
//     'password',
//     'first_name',
//     'middle_name',
//     'last_name',
//     'major',
//     'birth_date',
//     'workload_hours',
//     'overload_priority',
//     'approved_at',
//     'gender_id',
//     'faculty_designation_id'
// ])]
// #[Table(keyType: 'string', incrementing: false)]
// class User extends Authenticatable
// {
//     /** @use HasFactory<\Database\Factories\UserFactory> */
//     use HasFactory, HasUuids;

//     protected $hidden = [
//         'password',
//         'remember_token',
//     ];

//     protected function casts(): array
//     {
//         return [
//             'password' => 'hashed',
//             'birth_date' => 'date',
//             'approved_at' => 'datetime',
//         ];
//     }

//     public function gender(): BelongsTo
//     {
//         return $this->belongsTo(Gender::class);
//     }

//     public function roles(): BelongsToMany
//     {
//         return $this->belongsToMany(Role::class, 'user_roles', 'user_id', 'role_id')
//             ->using(UserRole::class)
//             ->withPivot('id');
//     }

//     public function courses(): BelongsToMany
//     {
//         return $this->belongsToMany(Course::class, 'faculty_courses', 'faculty_id', 'course_id')
//             ->using(FacultyCourse::class)
//             ->withPivot('id');
//     }

//     public function workloadSchedules(): HasMany
//     {
//         return $this->hasMany(WorkloadSchedule::class, 'faculty_id');
//     }
// }
