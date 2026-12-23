<?php

use App\Enums\AssetMovementType;
use App\Enums\AssetStatus;
use App\Models\Area;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\Responsible;
use App\Models\User;

test('a transfer updates the asset and creates a movement', function () {
    $user = User::factory()->create();
    $originBranch = Branch::factory()->create();
    $originArea = Area::factory()->for($originBranch)->create();
    $destinationBranch = Branch::factory()->create();
    $destinationArea = Area::factory()->for($destinationBranch)->create();
    $responsible = Responsible::factory()->create();
    $asset = Asset::factory()->create([
        'branch_id' => $originBranch->id,
        'area_id' => $originArea->id,
        'status' => AssetStatus::Disponible,
    ]);

    $this->actingAs($user)
        ->post(route('assets.transfers.store', $asset), [
            'branch_id' => $destinationBranch->id,
            'area_id' => $destinationArea->id,
            'responsible_id' => $responsible->id,
            'notes' => 'Traslado de sede',
        ])
        ->assertRedirect(route('assets.show', $asset));

    $asset->refresh();

    expect($asset->branch_id)->toBe($destinationBranch->id)
        ->and($asset->area_id)->toBe($destinationArea->id)
        ->and($asset->responsible_id)->toBe($responsible->id)
        ->and($asset->status)->toBe(AssetStatus::Asignado);

    $this->assertDatabaseHas('asset_movements', [
        'asset_id' => $asset->id,
        'user_id' => $user->id,
        'type' => AssetMovementType::Traslado->value,
        'from_branch_id' => $originBranch->id,
        'to_branch_id' => $destinationBranch->id,
        'to_area_id' => $destinationArea->id,
        'to_responsible_id' => $responsible->id,
    ]);
});

test('a retired asset cannot be transferred', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    $area = Area::factory()->for($branch)->create();
    $asset = Asset::factory()->retired()->create([
        'branch_id' => $branch->id,
        'area_id' => $area->id,
    ]);

    $this->actingAs($user)
        ->from(route('assets.show', $asset))
        ->post(route('assets.transfers.store', $asset), [
            'branch_id' => $branch->id,
            'area_id' => $area->id,
        ])
        ->assertRedirect(route('assets.show', $asset))
        ->assertSessionHasErrors(['asset' => 'Un activo dado de baja no admite traslados ni reasignaciones.']);

    $this->assertDatabaseCount('asset_movements', 0);
});

test('retiring an asset records a baja movement', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    $area = Area::factory()->for($branch)->create();
    $asset = Asset::factory()->create([
        'branch_id' => $branch->id,
        'area_id' => $area->id,
        'status' => AssetStatus::Disponible,
    ]);

    $this->actingAs($user)
        ->post(route('assets.status.store', $asset), [
            'status' => AssetStatus::DadoDeBaja->value,
            'notes' => 'Equipo obsoleto',
        ])
        ->assertRedirect(route('assets.show', $asset));

    expect($asset->refresh()->status)->toBe(AssetStatus::DadoDeBaja);

    $this->assertDatabaseHas('asset_movements', [
        'asset_id' => $asset->id,
        'type' => AssetMovementType::Baja->value,
        'to_status' => AssetStatus::DadoDeBaja->value,
    ]);
});

test('removing the responsible makes an assigned asset available', function () {
    $asset = Asset::factory()->assigned()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('assets.transfers.store', $asset), [
            'branch_id' => $asset->branch_id,
            'area_id' => $asset->area_id,
            'responsible_id' => '',
        ])
        ->assertSessionHasNoErrors();

    expect($asset->refresh())
        ->status->toBe(AssetStatus::Disponible)
        ->responsible_id->toBeNull();
});

test('a transfer without changes is rejected', function () {
    $asset = Asset::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('assets.transfers.store', $asset), [
            'branch_id' => $asset->branch_id,
            'area_id' => $asset->area_id,
        ])
        ->assertSessionHasErrors(['asset' => 'El traslado no cambia la ubicación ni el responsable.']);

    $this->assertDatabaseCount('asset_movements', 0);
});

test('a status change without changes is rejected', function () {
    $asset = Asset::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('assets.status.store', $asset), ['status' => AssetStatus::Disponible->value])
        ->assertSessionHasErrors(['status' => 'El activo ya se encuentra en ese estado.']);

    $this->assertDatabaseCount('asset_movements', 0);
});
