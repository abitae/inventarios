<?php

use App\Enums\AssetMovementType;
use App\Enums\AssetStatus;
use App\Models\Area;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\Responsible;
use App\Models\User;
use App\Support\XlsxWorkbook;
use Illuminate\Http\UploadedFile;

function uploadedAssetSpreadsheet(array $headers, array $rows, string $name = 'activos.xlsx'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'xlsx');
    app(XlsxWorkbook::class)->write($path, $headers, $rows);

    return new UploadedFile(
        $path,
        $name,
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true,
    );
}

test('guests are redirected to login when exporting assets', function () {
    $this->get(route('assets.export'))
        ->assertRedirect(route('login'));
});

test('guests are redirected to login when importing assets', function () {
    $this->post(route('assets.import'))
        ->assertRedirect(route('login'));
});

test('authenticated users can export assets to excel', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create(['code' => 'LIM']);
    $area = Area::factory()->for($branch)->create(['code' => 'SIS']);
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

    $response = $this->actingAs($user)
        ->get(route('assets.export', ['search' => 'Laptop']));

    $response->assertOk()
        ->assertDownload('activos.xlsx');

    $rows = app(XlsxWorkbook::class)->read($response->baseResponse->getFile()->getPathname());

    expect($rows[0])->toBe([
        'codigo',
        'nombre',
        'descripcion',
        'numero_serie',
        'marca',
        'modelo',
        'estado',
        'sucursal',
        'area',
        'responsable',
        'fecha_adquisicion',
        'notas',
    ])
        ->and($rows)->toHaveCount(2)
        ->and($rows[1][0])->toBe('ACT-000010')
        ->and($rows[1][1])->toBe('Laptop Dell')
        ->and($rows[1][7])->toBe('LIM')
        ->and($rows[1][8])->toBe('SIS');
});

test('authenticated users can download the asset import template', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('assets.import.template'))
        ->assertOk()
        ->assertDownload('plantilla-activos.xlsx');
});

test('authenticated users can import a new asset from excel', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create(['code' => 'LIM', 'name' => 'Lima']);
    $area = Area::factory()->for($branch)->create(['code' => 'SIS', 'name' => 'Sistemas']);

    $this->actingAs($user)
        ->post(route('assets.import'), [
            'file' => uploadedAssetSpreadsheet(
                ['codigo', 'nombre', 'estado', 'sucursal', 'area'],
                [['', 'Laptop Dell', 'Disponible', 'LIM', 'SIS']],
            ),
        ])
        ->assertRedirect(route('assets.index'))
        ->assertInertiaFlash('toast.message', 'Importación terminada: 1 creados, 0 actualizados, 0 con error.');

    $asset = Asset::query()->first();

    expect($asset)->not->toBeNull()
        ->and($asset->name)->toBe('Laptop Dell')
        ->and($asset->code)->toBe('ACT-000001')
        ->and($asset->branch_id)->toBe($branch->id)
        ->and($asset->area_id)->toBe($area->id);

    $this->assertDatabaseHas('asset_movements', [
        'asset_id' => $asset->id,
        'user_id' => $user->id,
        'type' => AssetMovementType::Alta->value,
    ]);
});

test('authenticated users can update an existing asset from excel', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create(['code' => 'LIM']);
    $area = Area::factory()->for($branch)->create(['code' => 'SIS']);
    $asset = Asset::factory()->create([
        'code' => 'ACT-000010',
        'name' => 'Laptop Dell',
        'branch_id' => $branch->id,
        'area_id' => $area->id,
        'status' => AssetStatus::Disponible,
    ]);

    $this->actingAs($user)
        ->post(route('assets.import'), [
            'file' => uploadedAssetSpreadsheet(
                ['codigo', 'nombre', 'sucursal', 'area'],
                [['ACT-000010', 'Laptop Dell XPS', 'LIM', 'SIS']],
            ),
        ])
        ->assertRedirect(route('assets.index'));

    expect($asset->refresh()->name)->toBe('Laptop Dell XPS');
});

test('importing assets rejects a file that is not excel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('assets.index'))
        ->post(route('assets.import'), [
            'file' => UploadedFile::fake()->create('activos.csv', 20, 'text/csv'),
        ])
        ->assertRedirect(route('assets.index'))
        ->assertSessionHasErrors(['file' => 'El archivo debe ser un Excel .xlsx.']);

    $this->assertDatabaseCount('assets', 0);
});

test('importing assets reports an unknown branch without creating the row', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create(['code' => 'LIM']);
    Area::factory()->for($branch)->create(['code' => 'SIS']);

    $this->actingAs($user)
        ->post(route('assets.import'), [
            'file' => uploadedAssetSpreadsheet(
                ['codigo', 'nombre', 'sucursal', 'area'],
                [['', 'Laptop Dell', 'XXX', 'SIS']],
            ),
        ])
        ->assertRedirect(route('assets.index'))
        ->assertInertiaFlash('importResult.failed', 1)
        ->assertInertiaFlash('importResult.errors.0', 'Fila 2: No se encontró una sucursal activa con ese código o nombre.');

    $this->assertDatabaseCount('assets', 0);
});

test('importing an assigned asset without a responsible reports the row error', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create(['code' => 'LIM']);
    Area::factory()->for($branch)->create(['code' => 'SIS']);

    $this->actingAs($user)
        ->post(route('assets.import'), [
            'file' => uploadedAssetSpreadsheet(
                ['codigo', 'nombre', 'estado', 'sucursal', 'area'],
                [['', 'Laptop Dell', 'Asignado', 'LIM', 'SIS']],
            ),
        ])
        ->assertRedirect(route('assets.index'))
        ->assertInertiaFlash('importResult.errors.0', 'Fila 2: Un activo asignado requiere un responsable.');

    $this->assertDatabaseCount('assets', 0);
});
