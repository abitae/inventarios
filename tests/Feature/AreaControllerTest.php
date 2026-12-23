<?php

use App\Models\Area;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to login when visiting areas', function () {
    $this->get(route('areas.index'))
        ->assertRedirect(route('login'));
});

test('authenticated users are redirected from areas to branches', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('areas.index'))
        ->assertRedirect(route('branches.index'));
});

test('authenticated users can view branch areas on the branches index', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    Area::factory()->for($branch)->create(['code' => 'SIS']);

    $this->actingAs($user)
        ->get(route('branches.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('branches/Index')
            ->has('branches', 1)
            ->has('branches.0.areas', 1)
            ->where('branches.0.areas.0.code', 'SIS'),
        );
});

test('authenticated users can create an area for a branch', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();

    $this->actingAs($user)
        ->post(route('areas.store'), [
            'branch_id' => $branch->id,
            'name' => 'Sistemas',
            'code' => 'SIS',
            'is_active' => true,
        ])
        ->assertRedirect(route('branches.index'));

    $this->assertDatabaseHas('areas', [
        'branch_id' => $branch->id,
        'code' => 'SIS',
        'name' => 'Sistemas',
    ]);
});

test('area code must be unique within a branch', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    Area::factory()->for($branch)->create(['code' => 'SIS']);

    $this->actingAs($user)
        ->from(route('branches.index'))
        ->post(route('areas.store'), [
            'branch_id' => $branch->id,
            'name' => 'Sistemas 2',
            'code' => 'SIS',
        ])
        ->assertRedirect(route('branches.index'))
        ->assertSessionHasErrors('code');
});

test('an area with assets cannot move to another branch', function () {
    $area = Area::factory()->create();
    Asset::factory()->create(['branch_id' => $area->branch_id, 'area_id' => $area->id]);
    $otherBranch = Branch::factory()->create();

    $this->actingAs(User::factory()->create())
        ->put(route('areas.update', $area), [
            'branch_id' => $otherBranch->id,
            'name' => $area->name,
            'code' => $area->code,
        ])
        ->assertSessionHasErrors(['branch_id' => 'No se puede cambiar la sucursal de un área con activos o responsables.']);

    expect($area->refresh()->branch_id)->not->toBe($otherBranch->id);
});
