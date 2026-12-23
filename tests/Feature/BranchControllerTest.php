<?php

use App\Models\Branch;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to login when visiting branches', function () {
    $this->get(route('branches.index'))
        ->assertRedirect(route('login'));
});

test('authenticated users can view the branches index', function () {
    $user = User::factory()->create();
    Branch::factory()->create(['name' => 'Lima', 'code' => 'LIM']);

    $this->actingAs($user)
        ->get(route('branches.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('branches/Index')
            ->has('branches', 1)
            ->where('branches.0.code', 'LIM'),
        );
});

test('authenticated users can create a branch', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('branches.store'), [
            'name' => 'Lima',
            'code' => 'LIM',
            'address' => 'Av. Principal 123',
            'is_active' => true,
        ])
        ->assertRedirect(route('branches.index'))
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Sucursal creada.',
        ]);

    $this->assertDatabaseHas('branches', [
        'name' => 'Lima',
        'code' => 'LIM',
    ]);
});

test('branch code must be unique', function () {
    $user = User::factory()->create();
    Branch::factory()->create(['code' => 'LIM']);

    $this->actingAs($user)
        ->from(route('branches.index'))
        ->post(route('branches.store'), [
            'name' => 'Lima 2',
            'code' => 'LIM',
        ])
        ->assertRedirect(route('branches.index'))
        ->assertSessionHasErrors(['code' => 'El código ya ha sido registrado.']);
});

test('authenticated users can deactivate a branch', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();

    $this->actingAs($user)
        ->delete(route('branches.destroy', $branch))
        ->assertRedirect(route('branches.index'));

    expect($branch->refresh()->is_active)->toBeFalse();
    $this->assertModelExists($branch);
});
