<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    */

    'defaults' => [
        'guard' => 'sanctum',
        'passwords' => 'users',
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | One users table backs every role (Customer, Pharmacist, Franchise Staff,
    | Franchise Owner, Delivery Agent, Super Admin, Finance/Admin). Which
    | "portal" a request belongs to (customer / franchise / delivery / admin)
    | is enforced by Spatie role middleware on route groups in routes/api.php,
    | not by separate guards. This keeps a single source of truth for users
    | while still giving each client app its own scoped set of endpoints.
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        'sanctum' => [
            'driver' => 'sanctum',
            'provider' => 'users',
        ],

        // Claude (MCP connector): OAuth access tokens issued by Laravel
        // Passport. Only used by the /mcp endpoint - see routes/ai.php.
        'api' => [
            'driver' => 'passport',
            'provider' => 'mcp_users',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => App\Models\User::class,
        ],

        // The same users table, through a model that carries Passport's
        // token trait (User already carries Sanctum's for the mobile apps,
        // and the two can't share one class).
        'mcp_users' => [
            'driver' => 'eloquent',
            'model' => App\Models\McpUser::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    */

    'password_timeout' => 10800,

];
