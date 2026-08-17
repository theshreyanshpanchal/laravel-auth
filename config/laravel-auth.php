<?php

return [

    'user_model' => env('LARAVERSE_AUTH_USER_MODEL', \Laraverse\LaravelAuth\Models\User::class),

    'guard' => env('LARAVERSE_AUTH_GUARD', 'sanctum'),

    'route_prefix' => env('LARAVERSE_AUTH_PREFIX', 'api/v1/auth'),

    'route_middleware' => ['api'],

    'token_name' => env('LARAVERSE_AUTH_TOKEN_NAME', 'auth-token'),

    /*
    | Token expiration in minutes. Null means tokens never expire (Sanctum default).
    | Example: 10080 = 7 days.
    */
    'token_expiration_minutes' => env('LARAVERSE_AUTH_TOKEN_EXPIRATION', 10080),

    /*
    | Abilities assigned to newly issued Sanctum tokens.
    */
    'token_abilities' => ['*'],

    'default_role' => env('LARAVERSE_AUTH_DEFAULT_ROLE', 'user'),

    'rbac_json_path' => null,

    'load_package_routes' => true,

    'load_session_routes' => true,

    'session' => [
        'route_prefix' => env('LARAVERSE_ADMIN_PREFIX', 'admin'),
        'route_middleware' => ['web'],
        'guard' => 'web',
    ],

    /*
    | Seeded admin credentials are for local/dev only. Change LARAVERSE_ADMIN_PASSWORD
    | before production and keep LARAVERSE_ADMIN_FORCE_PASSWORD_CHANGE=true so the
    | admin must set a new password on first login.
    */
    'admin' => [
        'name' => env('LARAVERSE_ADMIN_NAME', 'Admin User'),
        'email' => env('LARAVERSE_ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('LARAVERSE_ADMIN_PASSWORD', 'password'),
        'role' => env('LARAVERSE_ADMIN_ROLE', 'admin'),
        'force_password_change' => env('LARAVERSE_ADMIN_FORCE_PASSWORD_CHANGE', true),
    ],

    'rate_limiting' => [
        'guest' => [
            'max_attempts' => 10,
            'decay_minutes' => 1,
        ],
        'admin_login' => [
            'max_attempts' => 5,
            'decay_minutes' => 1,
        ],
    ],

    'otp' => [
        'length' => 6,
        'ttl_minutes' => 10,
        'max_attempts' => 5,
    ],

    'permission_middleware' => [
        'profile.show' => 'view-profile',
        'profile.update' => 'update-profile',
    ],

];
