<?php

namespace App\Permissions\V1;

use App\Const\RoleRecords;
use App\Models\User;

/**
 * Every ability name in one place, plus the rule that decides who receives which.
 *
 * Format: resource:action. "own" means "only for things I own".
 */
final class Abilities
{
    // Building abilities

    public const ShowBuilding = 'building:show';
    public const IndexBuilding = 'building:index';
    public const CreateBuilding = 'building:create';
    public const UpdateBuilding = 'building:update';
    public const ReplaceBuilding = 'building:replace';
    public const DeleteBuilding = 'building:delete';
    

    // User management abilities (managers only)
    public const CreateUser = 'user:create';
    public const UpdateUser = 'user:update';
    public const ReplaceUser = 'user:replace';
    public const DeleteUser = 'user:delete';

    /**
     * Returns the list of abilities a user receives. The list is written into the
     * JWT at login, so the policies can read it without querying the database.
     */
    public static function getAbilities(User $user): array
    {
        // Managers may act on anything
        
        
        if ((string) $user->role_id === RoleRecords::ROLES['registrar']['id']) {
            return [
                self::ShowBuilding,
                self::IndexBuilding,
                self::CreateBuilding,
                self::UpdateBuilding,
                self::ReplaceBuilding,
                self::DeleteBuilding,

                self::CreateUser,
                self::UpdateUser,
                self::ReplaceUser,
                self::DeleteUser,
            ];
        }
        else if ((string) $user->role_id === RoleRecords::ROLES['professor']['id']) {
            return [
                self::ShowBuilding,
                self::IndexBuilding,
            ];
        }


        // Regular users may only act on their own products
        return [
        ];
    }
}