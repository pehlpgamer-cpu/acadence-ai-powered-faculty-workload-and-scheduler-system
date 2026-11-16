<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * Custom Spatie permission check registered through Gate::before().
     *
     * @param  array<int, mixed>  $arguments
     */
    public function passesPermissionCheck(string $ability, array $arguments = []): bool
    {
        $target = $arguments[0] ?? null;

        if (in_array($ability, ['replace', 'update'], true)
            && $target instanceof self
            && $this->is($target)) {
            return true;
        }

        return $this->checkPermissionTo($ability);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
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
