<?php

use App\Enums\AssetMovementType;
use App\Enums\AssetStatus;
use App\Models\Area;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\Responsible;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to login when visiting assets', function () {
    $this->get(route('assets.index'))
        ->assertRedirect(route('login'));
});

test('creating an asset generates a unique code and records an alta movement', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    $area = Area::factory()->for($branch)->create();

    $this->actingAs($user)
        ->post(route('assets.store'), [
            'name' => 'Laptop Dell',
            'status' => AssetStatus::Disponible->value,
            'branch_id' => $branch->id,
            'area_id' => $area->id,
        ])
        ->assertRedirect();

    $asset = Asset::query()->first();

    expect($asset)->not->toBeNull()
        ->and($asset->code)->toBe('ACT-000001');

    $this->assertDatabaseHas('asset_movements', [
        'asset_id' => $asset->id,
        'user_id' => $user->id,
        'type' => AssetMovementType::Alta->value,
        'to_branch_id' => $branch->id,
        'to_area_id' => $area->id,
    ]);
});

test('asset area must belong to the selected branch', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    $otherBranch = Branch::factory()->create();
    $area = Area::factory()->for($otherBranch)->create();

    $this->actingAs($user)
        ->from(route('assets.index'))
        ->post(route('assets.store'), [
            'name' => 'Laptop Dell',
            'status' => AssetStatus::Disponible->value,
            'branch_id' => $branch->id,
            'area_id' => $area->id,
        ])
        ->assertRedirect(route('assets.index'))
        ->assertSessionHasErrors(['area_id' => 'El área debe pertenecer a la sucursal seleccionada.']);

    $this->assertDatabaseCount('assets', 0);
});

test('an assigned asset requires a responsible', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    $area = Area::factory()->for($branch)->create();

    $this->actingAs($user)
        ->from(route('assets.index'))
        ->post(route('assets.store'), [
            'name' => 'Laptop Dell',
            'status' => AssetStatus::Asignado->value,
            'branch_id' => $branch->id,
            'area_id' => $area->id,
        ])
        ->assertRedirect(route('assets.index'))
        ->assertSessionHasErrors(['responsible_id' => 'Un activo asignado requiere un responsable.']);
});

test('authenticated users can view an asset and its history', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    $area = Area::factory()->for($branch)->create();

    $this->actingAs($user)
        ->post(route('assets.store'), [
            'name' => 'Laptop Dell',
            'status' => AssetStatus::Disponible->value,
            'branch_id' => $branch->id,
            'area_id' => $area->id,
        ]);

    $asset = Asset::query()->firstOrFail();

    $this->actingAs($user)
        ->get(route('assets.show', $asset))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('assets/Show')
            ->where('asset.code', $asset->code)
            ->has('asset.movements', 1),
        );
});

test('asset index can be filtered by search and status', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    $area = Area::factory()->for($branch)->create();
    Asset::factory()->create([
        'code' => 'ACT-000010',
        'name' => 'Laptop Dell',
        'status' => AssetStatus::Disponible,
        'branch_id' => $branch->id,
        'area_id' => $area->id,
    ]);
    Asset::factory()->create([
        'code' => 'ACT-000011',
        'name' => 'Impresora HP',
        'status' => AssetStatus::Asignado,
        'branch_id' => $branch->id,
        'area_id' => $area->id,
        'responsible_id' => Responsible::factory(),
    ]);

    $this->actingAs($user)
        ->get(route('assets.index', ['search' => 'Laptop', 'status' => 'disponible']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('assets/Index')
            ->has('assets.data', 1)
            ->has('formOptions.branches')
            ->where('assets.data.0.code', 'ACT-000010'),
        );
});

test('a new asset with a responsible is stored as assigned', function () {
    $area = Area::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('assets.store'), [
            'name' => 'Laptop Dell',
            'status' => AssetStatus::Disponible->value,
            'branch_id' => $area->branch_id,
            'area_id' => $area->id,
            'responsible_id' => Responsible::factory()->create()->id,
        ])
        ->assertSessionHasNoErrors();

    expect(Asset::query()->firstOrFail()->status)->toBe(AssetStatus::Asignado);
});

test('a new asset cannot be registered as retired', function () {
    $area = Area::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('assets.store'), [
            'name' => 'Laptop Dell',
            'status' => AssetStatus::DadoDeBaja->value,
            'branch_id' => $area->branch_id,
            'area_id' => $area->id,
        ])
        ->assertSessionHasErrors('status');

    $this->assertDatabaseCount('assets', 0);
});

test('saving a repeated serial number succeeds with a warning', function () {
    Asset::factory()->create(['code' => 'ACT-000010', 'serial_number' => 'SN-1']);
    $asset = Asset::factory()->create(['serial_number' => null]);

    $this->actingAs(User::factory()->create())
        ->put(route('assets.update', $asset), [
            'name' => 'Laptop Dell',
            'serial_number' => 'SN-1',
            'purchase_cost' => '1500.50',
        ])
        ->assertInertiaFlash('toast.type', 'warning')
        ->assertInertiaFlash('toast.message', 'Activo actualizado. El número de serie ya está registrado en ACT-000010.');

    expect($asset->refresh())
        ->serial_number->toBe('SN-1')
        ->purchase_cost->toBe('1500.50');
});

test('asset index searches by serial number and ignores malformed filters', function () {
    Asset::factory()->create(['serial_number' => 'ZX-777']);
    Asset::factory()->create(['serial_number' => 'AB-111']);

    $this->actingAs(User::factory()->create())
        ->get(route('assets.index', ['search' => 'ZX-7', 'status' => ['x']]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('assets.data', 1)
            ->where('assets.data.0.serial_number', 'ZX-777'));
});

test('asset labels include a qr for each filtered asset', function () {
    $asset = Asset::factory()->create();
    Asset::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('assets.labels', ['asset' => $asset->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('print/Labels')
            ->has('labels.data', 1)
            ->where('labels.data.0.code', $asset->code)
            ->where('labels.data.0.qr', fn (string $svg) => str_starts_with($svg, '<svg')));
});
