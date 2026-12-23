<?php

use App\Enums\AssetStatus;
use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Area;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\Category;
use App\Models\InventoryCount;
use App\Models\Responsible;
use App\Models\User;

test('each role grants its permissions', function (UserRole $role, array $granted) {
    $user = User::factory()->create(['role' => $role]);

    $allowed = array_values(array_filter(Permission::cases(), fn (Permission $permission) => $user->can($permission)));

    expect($allowed)->toBe($granted);
})->with([
    'administrador' => [UserRole::Administrador, Permission::cases()],
    'operador' => [UserRole::Operador, [Permission::ManageAssets]],
    'consulta' => [UserRole::Consulta, []],
]);

dataset('asset writes', [
    'create asset' => ['post', fn () => route('assets.store')],
    'update asset' => ['put', fn () => route('assets.update', Asset::factory()->create())],
    'transfer' => ['post', fn () => route('assets.transfers.store', Asset::factory()->create())],
    'change status' => ['post', fn () => route('assets.status.store', Asset::factory()->create())],
    'upload images' => ['post', fn () => route('assets.images.store', Asset::factory()->create())],
    'import' => ['post', fn () => route('assets.import')],
    'open count' => ['post', fn () => route('counts.store')],
    'mark count' => ['post', fn () => route('counts.items.store', InventoryCount::factory()->create())],
]);

dataset('admin writes', [
    'create branch' => ['post', fn () => route('branches.store')],
    'update branch' => ['put', fn () => route('branches.update', Branch::factory()->create())],
    'deactivate area' => ['delete', fn () => route('areas.destroy', Area::factory()->create())],
    'create category' => ['post', fn () => route('categories.store')],
    'deactivate category' => ['delete', fn () => route('categories.destroy', Category::factory()->create())],
    'create responsible' => ['post', fn () => route('responsibles.store')],
    'deactivate responsible' => ['delete', fn () => route('responsibles.destroy', Responsible::factory()->create())],
    'close count' => ['post', fn () => route('counts.close', InventoryCount::factory()->create())],
    'list users' => ['get', fn () => route('users.index')],
    'create user' => ['post', fn () => route('users.store')],
    'send access link' => ['post', fn () => route('users.access-link.store', User::factory()->create())],
]);

test('read-only users cannot write assets', function (string $method, string $url) {
    $this->actingAs(User::factory()->consulta()->create())
        ->{$method}($url)
        ->assertForbidden();
})->with('asset writes');

test('operators can reach asset writes', function (string $method, string $url) {
    $response = $this->actingAs(User::factory()->operador()->create())->{$method}($url);

    expect($response->status())->toBe(302);
})->with('asset writes');

test('operators cannot reach administrator actions', function (string $method, string $url) {
    $this->actingAs(User::factory()->operador()->create())
        ->{$method}($url)
        ->assertForbidden();
})->with('admin writes');

test('read-only users can open every read page', function (string $url) {
    $this->actingAs(User::factory()->consulta()->create())
        ->get($url)
        ->assertOk();
})->with([
    'dashboard' => [fn () => route('dashboard')],
    'branches' => [fn () => route('branches.index')],
    'categories' => [fn () => route('categories.index')],
    'responsibles' => [fn () => route('responsibles.index')],
    'responsible' => [fn () => route('responsibles.show', Responsible::factory()->create())],
    'assets' => [fn () => route('assets.index')],
    'asset' => [fn () => route('assets.show', Asset::factory()->create())],
    'export' => [fn () => route('assets.export')],
    'counts' => [fn () => route('counts.index')],
    'count' => [fn () => route('counts.show', InventoryCount::factory()->create())],
    'movements' => [fn () => route('reports.movements')],
]);

test('operators cannot retire an asset', function () {
    $asset = Asset::factory()->create();

    $this->actingAs(User::factory()->operador()->create())
        ->post(route('assets.status.store', $asset), ['status' => AssetStatus::DadoDeBaja->value])
        ->assertForbidden();

    expect($asset->refresh()->status)->toBe(AssetStatus::Disponible);
});
