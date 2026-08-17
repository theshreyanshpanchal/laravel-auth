# laraverse/laravel-auth

Laravel Sanctum token APIs with 6-digit OTP email verification, OTP password reset, soft-deleted accounts, and JSON-driven RBAC (Spatie Permission).

## Requirements

- PHP 8.2+
- Laravel 11 or 12
- [laravel/sanctum](https://github.com/laravel/sanctum) ^4
- [spatie/laravel-permission](https://github.com/spatie/laravel-permission) ^6

Those packages are required by this library and must be installed in the host app.

## Install

```bash
composer require laraverse/laravel-auth
php artisan publish:sanctum-auth
php artisan migrate --seed
```

`publish:sanctum-auth` publishes config, migrations, RBAC JSON, and seeders.

Optional flags:

```bash
php artisan publish:sanctum-auth --migrate --seed
```

`--seed` runs `Laraverse\LaravelAuth\Database\Seeders\LaravelAuthSeeder`. After publishing seeders, you can also run the copies under `Database\Seeders`.

```bash
php artisan db:seed --class=Laraverse\\LaravelAuth\\Database\\Seeders\\LaravelAuthSeeder
```

## User model

Add Sanctum, Spatie roles, soft deletes, package permissions, and email verification:

```php
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Laraverse\LaravelAuth\Concerns\HasUserPermissions;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmailContract
{
    use HasApiTokens, HasRoles, SoftDeletes, HasUserPermissions, MustVerifyEmail;
}
```

## Auth guard

In `config/auth.php`, use a Sanctum guard (this package defaults `laravel-auth.guard` to `sanctum`):

```php
'guards' => [
    'sanctum' => [
        'driver' => 'sanctum',
        'provider' => 'users',
    ],
],
```

Set `LARAVERSE_AUTH_GUARD=sanctum` in `.env` if you override the default.

Point the users provider at this package user model (or set `LARAVERSE_AUTH_USER_MODEL` to your own class that uses the traits below):

```php
'providers' => [
    'users' => [
        'driver' => 'eloquent',
        'model' => \Laraverse\LaravelAuth\Models\User::class,
    ],
],
```

Run `php artisan db:seed --class=Laraverse\\LaravelAuth\\Database\\Seeders\\LaravelAuthSeeder` **before** registering users so the `user` role and permissions exist.

## API

Prefix: `api/auth` (`LARAVERSE_AUTH_PREFIX`). Guest routes need no token. Protected routes use `Authorization: Bearer {token}`.

| Method | Path | Body | Auth |
|---|---|---|---|
| POST | `/api/auth/register` | `name`, `email`, `password`, `password_confirmation` | Guest |
| POST | `/api/auth/email/verify` | `email`, `otp` | Guest |
| POST | `/api/auth/email/resend` | `email` | Guest |
| POST | `/api/auth/login` | `email`, `password` | Guest (verified users only) |
| POST | `/api/auth/logout` | — | Sanctum (revokes current token) |
| POST | `/api/auth/forgot-password` | `email` | Guest |
| POST | `/api/auth/reset-password` | `email`, `otp`, `password`, `password_confirmation` | Guest |
| PUT | `/api/auth/password` | `current_password`, `password`, `password_confirmation` | Sanctum |
| GET | `/api/auth/profile` | — | Sanctum + `view-profile` |
| PUT | `/api/auth/profile` | `name`, `email` | Sanctum + `update-profile` |
| DELETE | `/api/auth/account` | — | Sanctum (soft delete) |

Register creates an unverified user, assigns the default `user` role, and emails an OTP. No token is issued until login after verification.

Login returns a Sanctum token and user resource. Unverified users get 403. Soft-deleted users cannot log in.

Changing profile email clears `email_verified_at` and sends a new verification OTP.

## OTP

- 6-digit numeric codes, emailed (never returned in JSON)
- Stored hashed (`Hash::make`)
- Default TTL 10 minutes (`laravel-auth.otp.ttl_minutes`)
- Purposes: email verification (register) and password reset (forgot-password)
- Resend invalidates unused codes for the same email + purpose
- Failed verifies increment attempts (max 5)

## Soft delete

`DELETE /api/auth/account` sets `deleted_at`, revokes all tokens, and prefixes the email with `deleted_{id}_` so the original address can register again. Soft-deleted users cannot log in.

## RBAC

Published JSON: `app/Docs/roles_and_permissions.json` (package source: `resources/rbac/roles_and_permissions.json`). Override path with `laravel-auth.rbac_json_path`.

| Role | Permissions |
|---|---|
| `admin` | `dashboard`, `view-profile`, `update-profile` |
| `user` | `dashboard`, `view-profile`, `update-profile` |

Re-sync a role’s users after JSON changes:

```bash
php artisan permission:assign admin
```

## Example responses

Success (`ApiResponse::successResponse`):

```json
{
  "success": true,
  "message": "Logged in successfully",
  "data": {
    "token": "1|plainTextToken",
    "token_type": "Bearer",
    "user": {
      "id": 1,
      "name": "Jane Doe",
      "email": "jane@example.com"
    }
  }
}
```

Error (`ApiResponse::errorResponse`):

```json
{
  "success": false,
  "message": "Given data is invalid",
  "errors": {
    "email": ["The email field is required."]
  }
}
```

## Session auth

`php artisan publish:session-auth` is a stub. Session/web auth is not implemented. Use Sanctum (`publish:sanctum-auth`).
