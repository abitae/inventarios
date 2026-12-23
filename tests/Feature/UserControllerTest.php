<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

test('administrators create users who receive an access link', function () {
    Notification::fake();

    $this->actingAs(User::factory()->create())
        ->post(route('users.store'), [
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'role' => UserRole::Operador->value,
        ])
        ->assertRedirect(route('users.index'));

    $user = User::query()->where('email', 'ana@example.com')->firstOrFail();

    expect($user)
        ->role->toBe(UserRole::Operador)
        ->is_active->toBeTrue();
    Notification::assertSentTo($user, ResetPassword::class);
});

test('setting the password from the emailed link verifies the email', function () {
    $user = User::factory()->unverified()->create();

    $this->post(route('password.update'), [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'nueva-clave-123',
        'password_confirmation' => 'nueva-clave-123',
    ])->assertSessionHasNoErrors();

    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();
});

test('the last active administrator cannot be demoted or deactivated', function (array $change) {
    $admin = User::factory()->create();
    User::factory()->inactive()->create();

    $this->actingAs($admin)
        ->put(route('users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => $admin->role->value,
            'is_active' => true,
            ...$change,
        ])
        ->assertSessionHasErrors(['role' => 'Debe quedar al menos un administrador activo.']);

    expect($admin->refresh())
        ->role->toBe(UserRole::Administrador)
        ->is_active->toBeTrue();
})->with([
    'demoted' => [['role' => 'consulta']],
    'deactivated' => [['is_active' => false]],
]);

test('administrators can deactivate another user', function () {
    $user = User::factory()->operador()->create();

    $this->actingAs(User::factory()->create())
        ->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'is_active' => false,
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->is_active)->toBeFalse();
});

test('inactive users cannot sign in', function () {
    $user = User::factory()->inactive()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'Tu cuenta está desactivada.']);

    $this->assertGuest();
});

test('an open session ends when the user is deactivated', function () {
    $this->actingAs(User::factory()->inactive()->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('users cannot raise their own role from the profile', function () {
    $user = User::factory()->consulta()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Otro nombre',
            'email' => $user->email,
            'role' => UserRole::Administrador->value,
        ]);

    expect($user->refresh())
        ->name->toBe('Otro nombre')
        ->role->toBe(UserRole::Consulta);
});

test('the console command creates a verified administrator', function () {
    $this->artisan('inventory:create-admin')
        ->expectsQuestion('Nombre', 'Admin')
        ->expectsQuestion('Correo electrónico', 'admin@example.com')
        ->expectsQuestion('Contraseña', 'clave-segura-1')
        ->expectsQuestion('Repite la contraseña', 'clave-segura-1')
        ->assertSuccessful();

    expect(User::query()->firstOrFail())
        ->role->toBe(UserRole::Administrador)
        ->hasVerifiedEmail()->toBeTrue();
});
