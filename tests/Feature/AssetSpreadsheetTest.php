<?php

use App\Enums\AssetMovementType;
use App\Enums\AssetStatus;
use App\Models\Area;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\Category;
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
        'categoria',
        'costo',
        'proveedor',
        'factura',
        'garantia_hasta',
    ])
        ->and($rows)->toHaveCount(2)
        ->and($rows[1][0])->toBe('ACT-000010')
        ->and($rows[1][1])->toBe('Laptop Dell')
        ->and($rows[1][7])->toBe('LIM')
        ->and($rows[1][8])->toBe('SIS');
});

test('the import template has no code column and its assets get generated codes', function () {
    $user = User::factory()->create();
    $area = Area::factory()->for(Branch::factory()->create(['code' => 'LIM']))->create(['code' => 'SIS']);

    $response = $this->actingAs($user)
        ->get(route('assets.import.template'))
        ->assertOk()
        ->assertDownload('plantilla-activos.xlsx');

    $path = $response->baseResponse->getFile()->getPathname();
    [$headers, $example] = app(XlsxWorkbook::class)->read($path);

    expect($headers)->not->toContain('codigo')
        ->and($headers[0])->toBe('nombre')
        ->and($example)->toHaveSameSize($headers);

    $this->actingAs($user)
        ->post(route('assets.import'), ['file' => uploadedAssetSpreadsheet($headers, [$example, $example])])
        ->assertInertiaFlash('importResult.created', 2)
        ->assertInertiaFlash('importResult.errors', []);

    $assets = $area->assets()->get();

    expect($assets->pluck('code')->unique())->toHaveCount(2)
        ->and($assets->first())
        ->code->toMatch('/^ACT-\d{6}$/')
        ->name->toBe('Laptop de ejemplo')
        ->purchase_cost->toBe('1500.00');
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

test('import reads day-first dates and excel serial dates', function (string $value, string $expected) {
    $area = Area::factory()->for(Branch::factory()->create(['code' => 'LIM']))->create(['code' => 'SIS']);

    $this->actingAs(User::factory()->create())
        ->post(route('assets.import'), [
            'file' => uploadedAssetSpreadsheet(
                ['nombre', 'sucursal', 'area', 'fecha_adquisicion'],
                [['Laptop Dell', 'LIM', 'SIS', $value]],
            ),
        ])
        ->assertInertiaFlash('importResult.created', 1);

    expect($area->assets()->firstOrFail()->acquired_at->toDateString())->toBe($expected);
})->with([
    'day first' => ['05/03/2025', '2025-03-05'],
    'day above twelve' => ['31/12/2025', '2025-12-31'],
    'iso' => ['2025-03-05', '2025-03-05'],
    'excel serial' => ['45721', '2025-03-05'],
]);

test('import rejects invalid values and keeps the reported row number', function (string $column, string $value, string $message) {
    $area = Area::factory()->for(Branch::factory()->create(['code' => 'LIM']))->create(['code' => 'SIS']);

    $this->actingAs(User::factory()->create())
        ->post(route('assets.import'), [
            'file' => uploadedAssetSpreadsheet(
                ['nombre', 'sucursal', 'area', $column],
                [['', '', '', ''], ['', '', '', ''], ['Laptop Dell', 'LIM', 'SIS', $value]],
            ),
        ])
        ->assertInertiaFlash('importResult.failed', 1)
        ->assertInertiaFlash('importResult.errors.0', 'Fila 4: '.$message);

    expect($area->assets()->count())->toBe(0);
})->with([
    'impossible date' => ['fecha_adquisicion', '31/02/2025', 'La fecha de adquisición no es válida. Usa DD/MM/AAAA.'],
    'long brand' => ['marca', str_repeat('x', 256), 'El campo marca no debe ser mayor que 255 caracteres.'],
    'retired status' => ['estado', 'Dado de baja', 'Un activo nuevo no se puede registrar como dado de baja.'],
]);

test('a failed import row leaves the asset untouched', function () {
    $area = Area::factory()->for(Branch::factory()->create(['code' => 'LIM']))->create(['code' => 'SIS']);
    $asset = Asset::factory()->create([
        'code' => 'ACT-000010',
        'name' => 'Laptop Dell',
        'branch_id' => $area->branch_id,
        'area_id' => $area->id,
    ]);

    $this->actingAs(User::factory()->create())
        ->post(route('assets.import'), [
            'file' => uploadedAssetSpreadsheet(
                ['codigo', 'nombre', 'sucursal', 'area', 'estado'],
                [['ACT-000010', 'Nombre nuevo', 'LIM', 'SIS', 'Asignado']],
            ),
        ])
        ->assertInertiaFlash('importResult.errors.0', 'Fila 2: Un activo asignado requiere un responsable.');

    expect($asset->refresh()->name)->toBe('Laptop Dell');
});

test('importing an unmodified export changes nothing', function () {
    $user = User::factory()->create();
    $area = Area::factory()->inactive()->for(Branch::factory()->create(['is_active' => false]))->create();
    $location = ['branch_id' => $area->branch_id, 'area_id' => $area->id];
    Asset::factory()->retired()->create($location);
    Asset::factory()->assigned(Responsible::factory()->inactive()->create())->create([
        ...$location,
        'purchase_cost' => '1234.50',
        'warranty_expires_at' => '2027-01-31',
        'category_id' => Category::factory()->inactive(),
    ]);
    $export = $this->actingAs($user)->get(route('assets.export'))->baseResponse->getFile()->getPathname();

    $this->actingAs($user)
        ->post(route('assets.import'), ['file' => new UploadedFile($export, 'activos.xlsx', null, null, true)])
        ->assertInertiaFlash('importResult.errors', [])
        ->assertInertiaFlash('importResult.unchanged', 2);

    $this->assertDatabaseCount('asset_movements', 0);
});

test('adding a responsible to an exported available asset assigns it', function () {
    $responsible = Responsible::factory()->create(['name' => 'Ana Pérez', 'email' => 'ana@example.com']);
    $asset = Asset::factory()->create(['code' => 'ACT-000010']);

    $this->actingAs(User::factory()->create())
        ->post(route('assets.import'), [
            'file' => uploadedAssetSpreadsheet(
                ['codigo', 'nombre', 'sucursal', 'area', 'estado', 'responsable'],
                [['ACT-000010', '', '', '', 'Disponible', 'ana@example.com']],
            ),
        ])
        ->assertInertiaFlash('importResult.updated', 1);

    expect($asset->refresh())
        ->status->toBe(AssetStatus::Asignado)
        ->responsible_id->toBe($responsible->id);
});

test('import reads accounting columns', function (string $cost, string $expected) {
    $area = Area::factory()->for(Branch::factory()->create(['code' => 'LIM']))->create(['code' => 'SIS']);
    $category = Category::factory()->create(['code' => 'LAP']);

    $this->actingAs(User::factory()->create())
        ->post(route('assets.import'), [
            'file' => uploadedAssetSpreadsheet(
                ['nombre', 'sucursal', 'area', 'categoria', 'costo', 'garantia_hasta'],
                [['Laptop Dell', 'LIM', 'SIS', 'LAP', $cost, '31/01/2027']],
            ),
        ])
        ->assertInertiaFlash('importResult.created', 1);

    $asset = $area->assets()->firstOrFail();

    expect($asset->category_id)->toBe($category->id)
        ->and($asset->purchase_cost)->toBe($expected)
        ->and($asset->warranty_expires_at->toDateString())->toBe('2027-01-31');
})->with([
    'plain' => ['1234.5', '1234.50'],
    'thousands' => ['S/ 1,234.50', '1234.50'],
    'decimal comma' => ['1234,50', '1234.50'],
]);

test('operators cannot retire assets through an import', function () {
    $asset = Asset::factory()->create(['code' => 'ACT-000010']);

    $this->actingAs(User::factory()->operador()->create())
        ->post(route('assets.import'), [
            'file' => uploadedAssetSpreadsheet(
                ['codigo', 'nombre', 'sucursal', 'area', 'estado'],
                [['ACT-000010', '', '', '', 'Dado de baja']],
            ),
        ])
        ->assertInertiaFlash('importResult.errors.0', 'Fila 2: No tienes permiso para dar de baja activos.');

    expect($asset->refresh()->status)->toBe(AssetStatus::Disponible);
});
