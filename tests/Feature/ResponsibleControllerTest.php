<?php

use App\Models\Area;
use App\Models\Branch;
use App\Models\Responsible;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('authenticated users can create a responsible', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    $area = Area::factory()->for($branch)->create();

    $this->actingAs($user)
        ->post(route('responsibles.store'), [
            'name' => 'Ana Pérez',
            'email' => 'ana@inventario.local',
            'branch_id' => $branch->id,
            'area_id' => $area->id,
            'is_active' => true,
        ])
        ->assertRedirect(route('responsibles.index'));

    $this->assertDatabaseHas('responsibles', [
        'name' => 'Ana Pérez',
        'area_id' => $area->id,
    ]);
});

test('responsible area must belong to the selected branch', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    $otherBranch = Branch::factory()->create();
    $area = Area::factory()->for($otherBranch)->create();

    $this->actingAs($user)
        ->from(route('responsibles.index'))
        ->post(route('responsibles.store'), [
            'name' => 'Ana Pérez',
            'branch_id' => $branch->id,
            'area_id' => $area->id,
        ])
        ->assertRedirect(route('responsibles.index'))
        ->assertSessionHasErrors(['area_id' => 'El área debe pertenecer a la sucursal seleccionada.']);
});

test('authenticated users can view the responsibles index', function () {
    $user = User::factory()->create();
    Responsible::factory()->create(['name' => 'Ana Pérez']);

    $this->actingAs($user)
        ->get(route('responsibles.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('responsibles/Index')
            ->has('responsibles', 1)
            ->has('branches')
            ->has('areas'),
        );
});
