<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

// use App\Enums\AssetStatus;
// use App\Models\Area;
// use App\Models\Branch;
// use App\Models\Responsible;
// use App\Services\AssetMovementService;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Los datos de ejemplo no se cargan en producción. Usa inventory:create-admin.');
        }

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@open9.dev'],
            [
                'name' => 'Administrador',
                'password' => 'lobomalo123',
                'email_verified_at' => now(),
            ],
        );

        $admin->forceFill(['role' => UserRole::Administrador, 'is_active' => true])->save();

        // Datos de prueba: sucursales, áreas, responsables y activos.
        // $lima = Branch::query()->updateOrCreate(
        //     ['code' => 'LIM'],
        //     ['name' => 'Lima', 'address' => 'Av. Javier Prado 123', 'is_active' => true],
        // );
        //
        // $arequipa = Branch::query()->updateOrCreate(
        //     ['code' => 'AQP'],
        //     ['name' => 'Arequipa', 'address' => 'Calle Mercaderes 456', 'is_active' => true],
        // );
        //
        // $limaSistemas = Area::query()->updateOrCreate(
        //     ['branch_id' => $lima->id, 'code' => 'SIS'],
        //     ['name' => 'Sistemas', 'is_active' => true],
        // );
        //
        // $limaAdmin = Area::query()->updateOrCreate(
        //     ['branch_id' => $lima->id, 'code' => 'ADM'],
        //     ['name' => 'Administración', 'is_active' => true],
        // );
        //
        // $aqpOperaciones = Area::query()->updateOrCreate(
        //     ['branch_id' => $arequipa->id, 'code' => 'OPE'],
        //     ['name' => 'Operaciones', 'is_active' => true],
        // );
        //
        // $ana = Responsible::query()->updateOrCreate(
        //     ['email' => 'ana.perez@inventario.local'],
        //     [
        //         'name' => 'Ana Pérez',
        //         'phone' => '999111222',
        //         'branch_id' => $lima->id,
        //         'area_id' => $limaSistemas->id,
        //         'is_active' => true,
        //     ],
        // );
        //
        // $luis = Responsible::query()->updateOrCreate(
        //     ['email' => 'luis.rojas@inventario.local'],
        //     [
        //         'name' => 'Luis Rojas',
        //         'phone' => '999333444',
        //         'branch_id' => $lima->id,
        //         'area_id' => $limaAdmin->id,
        //         'is_active' => true,
        //     ],
        // );
        //
        // $maria = Responsible::query()->updateOrCreate(
        //     ['email' => 'maria.quispe@inventario.local'],
        //     [
        //         'name' => 'María Quispe',
        //         'phone' => '999555666',
        //         'branch_id' => $arequipa->id,
        //         'area_id' => $aqpOperaciones->id,
        //         'is_active' => true,
        //     ],
        // );
        //
        // if ($lima->assets()->exists()) {
        //     return;
        // }
        //
        // $service = app(AssetMovementService::class);
        //
        // $laptop = $service->create([
        //     'name' => 'Laptop Dell Latitude',
        //     'description' => 'Equipo de desarrollo',
        //     'serial_number' => 'DL-1001',
        //     'brand' => 'Dell',
        //     'model' => 'Latitude 5440',
        //     'status' => AssetStatus::Asignado->value,
        //     'branch_id' => $lima->id,
        //     'area_id' => $limaSistemas->id,
        //     'responsible_id' => $ana->id,
        //     'acquired_at' => '2025-03-12',
        //     'notes' => 'Alta inicial',
        // ], $admin);
        //
        // $service->create([
        //     'name' => 'Impresora HP LaserJet',
        //     'description' => 'Impresora de administración',
        //     'serial_number' => 'HP-2201',
        //     'brand' => 'HP',
        //     'model' => 'LaserJet Pro',
        //     'status' => AssetStatus::Disponible->value,
        //     'branch_id' => $lima->id,
        //     'area_id' => $limaAdmin->id,
        //     'responsible_id' => null,
        //     'acquired_at' => '2024-11-02',
        //     'notes' => null,
        // ], $admin);
        //
        // $proyector = $service->create([
        //     'name' => 'Proyector Epson',
        //     'description' => 'Sala de reuniones',
        //     'serial_number' => 'EP-3301',
        //     'brand' => 'Epson',
        //     'model' => 'EB-X49',
        //     'status' => AssetStatus::Disponible->value,
        //     'branch_id' => $lima->id,
        //     'area_id' => $limaAdmin->id,
        //     'responsible_id' => null,
        //     'acquired_at' => '2024-08-20',
        //     'notes' => null,
        // ], $admin);
        //
        // $service->transfer($proyector, [
        //     'branch_id' => $arequipa->id,
        //     'area_id' => $aqpOperaciones->id,
        //     'responsible_id' => $maria->id,
        //     'notes' => 'Traslado a Arequipa',
        // ], $admin);
        //
        // $service->create([
        //     'name' => 'Monitor LG 27',
        //     'description' => 'Monitor de respaldo',
        //     'serial_number' => 'LG-4401',
        //     'brand' => 'LG',
        //     'model' => '27UL500',
        //     'status' => AssetStatus::EnReparacion->value,
        //     'branch_id' => $lima->id,
        //     'area_id' => $limaSistemas->id,
        //     'responsible_id' => $luis->id,
        //     'acquired_at' => '2023-06-15',
        //     'notes' => 'Falla de panel',
        // ], $admin);
        //
        // unset($laptop);
    }
}
