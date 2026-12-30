<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * A row of the users table, as seen by the Claude (MCP) connector.
 *
 * User carries Laravel Sanctum's HasApiTokens (the customer and staff
 * apps log in with Sanctum tokens), and Passport's trait of the same name
 * can't be added to the same class. So OAuth tokens for Claude are tied
 * to this thin model instead - same table, same id, same roles (its morph
 * class is User's, so Spatie role lookups and activity-log causers point
 * at the real user). Anything beyond "who is this and are they a Super
 * Admin" goes through toUser().
 */
class McpUser extends Authenticatable implements OAuthenticatable
{
    use HasApiTokens, HasRoles, SoftDeletes;

    protected $table = 'users';

    /** Roles are assigned under the web (portal) guard. */
    protected $guard_name = 'web';

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function getMorphClass(): string
    {
        return (new User)->getMorphClass();
    }

    public function toUser(): User
    {
        return User::findOrFail($this->getKey());
    }
}
