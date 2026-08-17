<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laraverse\LaravelAuth\Models\User;
use Laraverse\LaravelAuth\Notifications\EmailVerificationOtpNotification;
use Laraverse\LaravelAuth\Notifications\PasswordResetOtpNotification;
use Laraverse\LaravelAuth\Services\RoleAndPermissionService;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\assertSoftDeleted;
use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

beforeEach(function () {
    Notification::fake();
});

it('registers a user and sends a verification otp', function () {
    $response = postJson(authUrl('register'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.email', 'jane@example.com');

    assertDatabaseHas('users', ['email' => 'jane@example.com', 'email_verified_at' => null]);

    Notification::assertSentOnDemand(EmailVerificationOtpNotification::class);
});

it('validates register payload', function () {
    postJson(authUrl('register'), [])
        ->assertUnprocessable()
        ->assertJsonPath('success', false);
});

it('verifies email with otp and allows login', function () {
    postJson(authUrl('register'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertCreated();

    $otp = extractOnDemandOtp(EmailVerificationOtpNotification::class);

    postJson(authUrl('email/verify'), [
        'email' => 'jane@example.com',
        'otp' => $otp,
    ])->assertOk()->assertJsonPath('success', true);

    postJson(authUrl('login'), [
        'email' => 'jane@example.com',
        'password' => 'password123',
    ])->assertOk()
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonStructure(['data' => ['token', 'user']]);
});

it('blocks login for unverified users', function () {
    User::factory()->unverified()->create([
        'email' => 'unverified@example.com',
        'password' => 'password123',
    ]);

    app(RoleAndPermissionService::class)->assignUserRoleWithPermissions(
        User::query()->where('email', 'unverified@example.com')->first(),
        'user'
    );

    postJson(authUrl('login'), [
        'email' => 'unverified@example.com',
        'password' => 'password123',
    ])->assertForbidden();
});

it('resends verification otp for unverified users', function () {
    postJson(authUrl('register'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    postJson(authUrl('email/resend'), [
        'email' => 'jane@example.com',
    ])->assertOk();
});

it('resets password using otp', function () {
    $user = User::factory()->verified()->create([
        'email' => 'reset@example.com',
        'password' => 'old-password',
    ]);

    app(RoleAndPermissionService::class)->assignUserRoleWithPermissions($user, 'user');

    postJson(authUrl('forgot-password'), [
        'email' => 'reset@example.com',
    ])->assertOk();

    $otp = extractOnDemandOtp(PasswordResetOtpNotification::class);

    postJson(authUrl('reset-password'), [
        'email' => 'reset@example.com',
        'otp' => $otp,
        'password' => 'new-password123',
        'password_confirmation' => 'new-password123',
    ])->assertOk();

    postJson(authUrl('login'), [
        'email' => 'reset@example.com',
        'password' => 'new-password123',
    ])->assertOk();
});

it('returns profile for authenticated users with permission', function () {
    $user = User::factory()->verified()->create([
        'email' => 'profile@example.com',
        'password' => 'password123',
    ]);

    app(RoleAndPermissionService::class)->assignUserRoleWithPermissions($user, 'user');
    $token = $user->createToken('test')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson(authUrl('profile'))
        ->assertOk()
        ->assertJsonPath('data.user.email', 'profile@example.com');
});

it('updates profile details', function () {
    $user = User::factory()->verified()->create([
        'email' => 'profile@example.com',
        'password' => 'password123',
    ]);

    app(RoleAndPermissionService::class)->assignUserRoleWithPermissions($user, 'user');
    $token = $user->createToken('test')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->putJson(authUrl('profile'), [
            'name' => 'Updated Name',
            'email' => 'profile@example.com',
        ])
        ->assertOk()
        ->assertJsonPath('data.user.name', 'Updated Name');
});

it('changes password for authenticated users', function () {
    $user = User::factory()->verified()->create([
        'email' => 'password@example.com',
        'password' => 'old-password123',
    ]);

    app(RoleAndPermissionService::class)->assignUserRoleWithPermissions($user, 'user');
    $token = $user->createToken('test')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->putJson(authUrl('password'), [
            'current_password' => 'old-password123',
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ])
        ->assertOk();

    expect(Hash::check('new-password123', $user->fresh()->password))->toBeTrue();

    $this->app['auth']->forgetGuards();

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson(authUrl('profile'))
        ->assertUnauthorized();
});

it('blocks login for soft deleted users', function () {
    $user = User::factory()->verified()->create([
        'email' => 'deleted@example.com',
        'password' => 'password123',
    ]);

    app(RoleAndPermissionService::class)->assignUserRoleWithPermissions($user, 'user');
    $user->delete();

    postJson(authUrl('login'), [
        'email' => 'deleted@example.com',
        'password' => 'password123',
    ])->assertUnauthorized();
});

it('logs out and revokes the current token', function () {
    $user = User::factory()->verified()->create();
    app(RoleAndPermissionService::class)->assignUserRoleWithPermissions($user, 'user');
    $token = $user->createToken('test')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson(authUrl('logout'))
        ->assertOk();

    $this->app['auth']->forgetGuards();

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson(authUrl('profile'))
        ->assertUnauthorized();
});

it('soft deletes account and revokes tokens', function () {
    $user = User::factory()->verified()->create([
        'email' => 'delete@example.com',
    ]);

    app(RoleAndPermissionService::class)->assignUserRoleWithPermissions($user, 'user');
    $token = $user->createToken('test')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson(authUrl('account'))
        ->assertOk();

    assertSoftDeleted('users', ['id' => $user->id]);

    $this->app['auth']->forgetGuards();

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson(authUrl('profile'))
        ->assertUnauthorized();
});

it('rate limits guest auth routes', function () {
    config([
        'laravel-auth.rate_limiting.guest.max_attempts' => 2,
        'laravel-auth.rate_limiting.guest.decay_minutes' => 1,
    ]);

    postJson(authUrl('login'), ['email' => 'missing@example.com', 'password' => 'wrong'])->assertUnauthorized();
    postJson(authUrl('login'), ['email' => 'missing@example.com', 'password' => 'wrong'])->assertUnauthorized();
    postJson(authUrl('login'), ['email' => 'missing@example.com', 'password' => 'wrong'])->assertTooManyRequests();
});

it('rolls back registration when default role is missing', function () {
    config(['laravel-auth.default_role' => 'missing-role']);

    postJson(authUrl('register'), [
        'name' => 'Jane Doe',
        'email' => 'rollback@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertUnprocessable();

    assertDatabaseMissing('users', ['email' => 'rollback@example.com']);

    Notification::assertNothingSent();
});
