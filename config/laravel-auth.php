<?php

return [

    'user_model' => env('LARAVERSE_AUTH_USER_MODEL', \Laraverse\LaravelAuth\Models\User::class),

    'guard' => env('LARAVERSE_AUTH_GUARD', 'sanctum'),

    'route_prefix' => env('LARAVERSE_AUTH_PREFIX', 'api/auth'),

    'route_middleware' => ['api'],

    'token_name' => env('LARAVERSE_AUTH_TOKEN_NAME', 'auth-token'),

    'default_role' => env('LARAVERSE_AUTH_DEFAULT_ROLE', 'user'),

    'rbac_json_path' => null,

    'load_package_routes' => true,

    'rate_limiting' => [
        'guest' => [
            'max_attempts' => 10,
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
