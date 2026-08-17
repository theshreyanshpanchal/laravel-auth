<?php

declare(strict_types=1);

use Laraverse\LaravelAuth\Models\User;
use Laraverse\LaravelAuth\Services\RoleAndPermissionService;

it('shows the admin login page', function () {
    $this->get(adminUrl('login'))
        ->assertOk()
        ->assertSee('Admin Login');
});

it('logs in an admin and redirects to dashboard', function () {
    $this->post(adminUrl('login'), [
        'email' => 'admin@example.com',
        'password' => 'password',
    ])->assertRedirect(adminUrl('/'));

    $this->assertAuthenticatedAs(User::query()->where('email', 'admin@example.com')->first());
});

it('rejects invalid admin credentials', function () {
    $this->post(adminUrl('login'), [
        'email' => 'admin@example.com',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('rejects non-admin users on login', function () {
    $user = User::factory()->verified()->create([
        'email' => 'user@example.com',
        'password' => 'password123',
    ]);

    app(RoleAndPermissionService::class)->assignUserRoleWithPermissions($user, 'user');

    $this->post(adminUrl('login'), [
        'email' => 'user@example.com',
        'password' => 'password123',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('lists registered users for admins', function () {
    $admin = User::query()->where('email', 'admin@example.com')->first();

    User::factory()->verified()->create(['email' => 'listed@example.com']);

    $this->actingAs($admin, 'web')
        ->get(adminUrl('users'))
        ->assertOk()
        ->assertSee('listed@example.com')
        ->assertSee('Registered Users');
});

it('shows last login timestamp after admin login', function () {
    $this->post(adminUrl('login'), [
        'email' => 'admin@example.com',
        'password' => 'password',
    ]);

    $admin = User::query()->where('email', 'admin@example.com')->first();

    expect($admin->fresh()->last_login_at)->not->toBeNull();
});

it('allows admin to change password', function () {
    $admin = User::query()->where('email', 'admin@example.com')->first();

    $this->actingAs($admin, 'web')
        ->put(adminUrl('password'), [
            'current_password' => 'password',
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ])
        ->assertRedirect(adminUrl('/'))
        ->assertSessionHas('status');

    expect(\Illuminate\Support\Facades\Hash::check('new-password123', $admin->fresh()->password))->toBeTrue();
});

it('logs out admin and redirects to login', function () {
    $admin = User::query()->where('email', 'admin@example.com')->first();

    $this->actingAs($admin, 'web')
        ->post(adminUrl('logout'))
        ->assertRedirect(adminUrl('login'));

    $this->assertGuest();
});

it('redirects guests away from protected admin routes', function () {
    $this->get(adminUrl('users'))
        ->assertRedirect(adminUrl('login'));
});

it('forces password change before accessing admin pages', function () {
    $admin = User::query()->where('email', 'admin@example.com')->first();
    $admin->forceFill(['must_change_password' => true])->save();

    $this->actingAs($admin, 'web')
        ->get(adminUrl('users'))
        ->assertRedirect(adminUrl('password'));
});

it('clears must change password flag after password update', function () {
    $admin = User::query()->where('email', 'admin@example.com')->first();
    $admin->forceFill(['must_change_password' => true])->save();

    $this->actingAs($admin, 'web')
        ->put(adminUrl('password'), [
            'current_password' => 'password',
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ])
        ->assertRedirect(adminUrl('/'));

    expect($admin->fresh()->must_change_password)->toBeFalse();
});

it('rate limits admin login attempts', function () {
    config([
        'laravel-auth.rate_limiting.admin_login.max_attempts' => 2,
        'laravel-auth.rate_limiting.admin_login.decay_minutes' => 1,
    ]);

    $this->post(adminUrl('login'), [
        'email' => 'admin@example.com',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->post(adminUrl('login'), [
        'email' => 'admin@example.com',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->post(adminUrl('login'), [
        'email' => 'admin@example.com',
        'password' => 'wrong-password',
    ])->assertTooManyRequests();
});
