<?php

use App\Enums\InventoryCountResult;
use App\Enums\InventoryCountStatus;
use App\Models\Area;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\InventoryCount;
use App\Models\User;
use App\Services\InventoryCountService;

/**
 * @param  array{branch_id: int, area_id?: int|null}  $scope
 */
function openCount(array $scope, ?User $user = null): InventoryCount
{
    return app(InventoryCountService::class)->open(
        ['area_id' => null, 'notes' => null, ...$scope],
        $user ?? User::factory()->create(),
    );
}

test('a complete count detects missing and misplaced assets and confirms a transfer', function () {
    $admin = User::factory()->create();
    $branch = Branch::factory()->create();
    $area = Area::factory()->for($branch)->create();
    $here = ['branch_id' => $branch->id, 'area_id' => $area->id];
    $found = Asset::factory()->create($here);
    $missing = Asset::factory()->create($here);
    Asset::factory()->retired()->create($here);
    $misplaced = Asset::factory()->create();

    $this->actingAs($admin)
        ->post(route('counts.store'), ['branch_id' => $branch->id])
        ->assertSessionHasNoErrors();
    $count = InventoryCount::query()->firstOrFail();
    expect($count->items()->pluck('asset_id')->all())->toBe([$found->id, $missing->id]);

    $this->post(route('counts.items.store', $count), ['code' => strtolower($found->code)])
        ->assertInertiaFlash('toast.type', 'success');
    $this->post(route('counts.items.store', $count), [
        'code' => route('assets.show', $misplaced),
        'area_id' => $area->id,
    ])->assertInertiaFlash('toast.type', 'warning');

    $this->post(route('counts.close', $count))->assertSessionHasNoErrors();

    $items = $count->items()->get()->keyBy('asset_id');
    expect($count->refresh()->status)->toBe(InventoryCountStatus::Cerrado)
        ->and($items[$found->id]->result)->toBe(InventoryCountResult::Encontrado)
        ->and($items[$missing->id]->result)->toBe(InventoryCountResult::Faltante)
        ->and($items[$misplaced->id]->result)->toBe(InventoryCountResult::FueraDeLugar)
        ->and($misplaced->refresh()->area_id)->not->toBe($area->id);

    $this->post(route('counts.items.transfer', [$count, $items[$misplaced->id]]))->assertSessionHasNoErrors();

    expect($misplaced->refresh()->area_id)->toBe($area->id);
    $this->assertDatabaseHas('asset_movements', [
        'asset_id' => $misplaced->id,
        'to_area_id' => $area->id,
        'notes' => 'Regularización del conteo #'.$count->id.'.',
    ]);
});

test('a closed count rejects new marks', function () {
    $asset = Asset::factory()->create();
    $count = InventoryCount::factory()->closed()->create(['branch_id' => $asset->branch_id]);

    $this->actingAs(User::factory()->create())
        ->post(route('counts.items.store', $count), ['code' => $asset->code, 'area_id' => $asset->area_id])
        ->assertSessionHasErrors(['count' => 'El conteo está cerrado y no admite cambios.']);

    $this->assertDatabaseCount('inventory_count_items', 0);
});

test('an asset from another branch needs the area where it was found', function () {
    $asset = Asset::factory()->create();
    $count = openCount(['branch_id' => Branch::factory()->create()->id]);

    $this->actingAs(User::factory()->create())
        ->post(route('counts.items.store', $count), ['code' => $asset->code])
        ->assertSessionHasErrors('area_id');

    $this->assertDatabaseCount('inventory_count_items', 0);
});

test('the found area must belong to the counted branch', function () {
    $asset = Asset::factory()->create();
    $count = openCount(['branch_id' => $asset->branch_id]);

    $this->actingAs(User::factory()->create())
        ->post(route('counts.items.store', $count), ['code' => $asset->code, 'area_id' => Area::factory()->create()->id])
        ->assertSessionHasErrors(['area_id' => 'El área debe pertenecer a la sucursal del conteo.']);
});

test('a second count cannot overlap an open one', function () {
    $area = Area::factory()->create();
    openCount(['branch_id' => $area->branch_id, 'area_id' => $area->id]);

    $this->actingAs(User::factory()->create())
        ->post(route('counts.store'), ['branch_id' => $area->branch_id])
        ->assertSessionHasErrors(['branch_id' => 'Ya hay un conteo abierto que incluye esa ubicación.']);

    $this->assertDatabaseCount('inventory_counts', 1);
});

test('unmarking an expected asset returns it to pending', function () {
    $user = User::factory()->create();
    $asset = Asset::factory()->create();
    $count = openCount(['branch_id' => $asset->branch_id]);
    $item = app(InventoryCountService::class)->mark($count, $asset->code, null, $user);

    $this->actingAs($user)
        ->delete(route('counts.items.destroy', [$count, $item]))
        ->assertSessionHasNoErrors();

    expect($item->refresh())
        ->result->toBe(InventoryCountResult::Pendiente)
        ->marked_at->toBeNull();
});
