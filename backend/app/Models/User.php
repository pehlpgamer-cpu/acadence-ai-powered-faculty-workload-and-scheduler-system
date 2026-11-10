<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
use App\Permissions\V1\Abilities;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use SoftDeletes, HasFactory, Notifiable;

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


    public function getJWTIdentifier()
    {
        return $this->getKey();
    }


    public function getJWTCustomClaims()
    {
        return [
            'abilities' => Abilities::getAbilities($this)
        ];
    }

    /**
     * Checks an ability stored in the current JWT, for example 'product:update'.
     * Sanctum's own tokenCan() does not read JWT claims, so we implement it here.
     */
    public function tokenCan(string $ability): bool
    {
        try {
            // Read the "abilities" claim of the token sent with this request
            $abilities = auth('api')->payload()->get('abilities') ?? [];
        } catch (\Throwable $e) {
            // No token, or an unreadable one: no abilities
            return false;
        }

        return in_array($ability, $abilities, true);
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

