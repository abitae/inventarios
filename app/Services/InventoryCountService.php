<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Enums\InventoryCountResult;
use App\Enums\InventoryCountStatus;
use App\Models\Area;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\InventoryCount;
use App\Models\InventoryCountItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryCountService
{
    public function __construct(private AssetMovementService $movements) {}

    /**
     * Open a count and freeze the list of assets expected in its scope.
     *
     * @param  array{branch_id: int, area_id: int|null, notes: string|null}  $data
     */
    public function open(array $data, User $user): InventoryCount
    {
        return DB::transaction(function () use ($data, $user): InventoryCount {
            Branch::query()->lockForUpdate()->findOrFail($data['branch_id']);

            $overlaps = InventoryCount::query()
                ->where('branch_id', $data['branch_id'])
                ->where('status', InventoryCountStatus::Abierto)
                ->when($data['area_id'] !== null, fn (Builder $query) => $query->where(
                    fn (Builder $inner) => $inner->whereNull('area_id')->orWhere('area_id', $data['area_id']),
                ))
                ->exists();

            if ($overlaps) {
                throw ValidationException::withMessages([
                    'branch_id' => 'Ya hay un conteo abierto que incluye esa ubicación.',
                ]);
            }

            $count = InventoryCount::query()->create([
                ...$data,
                'status' => InventoryCountStatus::Abierto,
                'opened_by' => $user->id,
            ]);

            Asset::query()
                ->where('branch_id', $count->branch_id)
                ->when($count->area_id !== null, fn (Builder $query) => $query->where('area_id', $count->area_id))
                ->where('status', '!=', AssetStatus::DadoDeBaja)
                ->select(['id', 'branch_id', 'area_id'])
                ->chunkById(500, function (Collection $assets) use ($count): void {
                    InventoryCountItem::query()->insert($assets->map(fn (Asset $asset): array => [
                        'inventory_count_id' => $count->id,
                        'asset_id' => $asset->id,
                        'is_expected' => true,
                        'expected_branch_id' => $asset->branch_id,
                        'expected_area_id' => $asset->area_id,
                        'result' => InventoryCountResult::Pendiente->value,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])->all());
                });

            return $count;
        });
    }

    /**
     * Mark an asset as seen, by its code or by the URL contained in its QR.
     */
    public function mark(InventoryCount $count, string $code, ?int $areaId, User $user): InventoryCountItem
    {
        return DB::transaction(function () use ($count, $code, $areaId, $user): InventoryCountItem {
            $count = $this->lockOpen($count);
            $asset = $this->findAsset($code);
            $foundAreaId = $count->area_id ?? $areaId;

            if ($foundAreaId !== null && ! Area::query()->whereKey($foundAreaId)->where('branch_id', $count->branch_id)->exists()) {
                throw ValidationException::withMessages([
                    'area_id' => 'El área debe pertenecer a la sucursal del conteo.',
                ]);
            }

            $item = $count->items()->firstOrNew(['asset_id' => $asset->id], [
                'is_expected' => false,
                'expected_branch_id' => $asset->branch_id,
                'expected_area_id' => $asset->area_id,
            ]);

            if (! $item->is_expected && $foundAreaId === null) {
                throw ValidationException::withMessages([
                    'area_id' => $asset->code.' no pertenece a esta sucursal. Selecciona el área donde lo encontraste.',
                ]);
            }

            $isInPlace = $item->is_expected
                && ($foundAreaId === null || $foundAreaId === $item->expected_area_id);

            $item->fill([
                'found_area_id' => $foundAreaId ?? $item->expected_area_id,
                'result' => $isInPlace ? InventoryCountResult::Encontrado : InventoryCountResult::FueraDeLugar,
                'marked_by' => $user->id,
                'marked_at' => now(),
            ])->save();

            return $item->setRelation('asset', $asset);
        });
    }

    public function unmark(InventoryCount $count, InventoryCountItem $item): void
    {
        DB::transaction(function () use ($count, $item): void {
            $this->lockOpen($count);

            if (! $item->is_expected) {
                $item->delete();

                return;
            }

            $item->update([
                'found_area_id' => null,
                'result' => InventoryCountResult::Pendiente,
                'marked_by' => null,
                'marked_at' => null,
            ]);
        });
    }

    public function close(InventoryCount $count, User $user): void
    {
        DB::transaction(function () use ($count, $user): void {
            $count = $this->lockOpen($count);

            $count->items()
                ->where('result', InventoryCountResult::Pendiente)
                ->update(['result' => InventoryCountResult::Faltante]);

            $count->update([
                'status' => InventoryCountStatus::Cerrado,
                'closed_by' => $user->id,
                'closed_at' => now(),
            ]);
        });
    }

    /**
     * Confirm the transfer proposed for an asset found in another place.
     */
    public function transferToFoundArea(InventoryCount $count, InventoryCountItem $item, User $user): void
    {
        if ($count->isOpen() || $item->result !== InventoryCountResult::FueraDeLugar || $item->found_area_id === null) {
            throw ValidationException::withMessages([
                'item' => 'Solo se regularizan activos fuera de lugar de un conteo cerrado.',
            ]);
        }

        $asset = $item->asset()->firstOrFail();

        if ($asset->branch_id !== $item->expected_branch_id || $asset->area_id !== $item->expected_area_id) {
            throw ValidationException::withMessages([
                'item' => 'El activo cambió de ubicación después del conteo. Revísalo desde su ficha.',
            ]);
        }

        $this->movements->transfer($asset, [
            'branch_id' => $count->branch_id,
            'area_id' => $item->found_area_id,
            'responsible_id' => $asset->responsible_id,
            'notes' => 'Regularización del conteo #'.$count->id.'.',
        ], $user);
    }

    private function lockOpen(InventoryCount $count): InventoryCount
    {
        $count = InventoryCount::query()->lockForUpdate()->findOrFail($count->id);

        if (! $count->isOpen()) {
            throw ValidationException::withMessages([
                'count' => 'El conteo está cerrado y no admite cambios.',
            ]);
        }

        return $count;
    }

    private function findAsset(string $code): Asset
    {
        $code = trim($code);
        $asset = preg_match('#/assets/(\d+)/?$#', $code, $matches) === 1
            ? Asset::query()->find((int) $matches[1])
            : Asset::query()->where('code', Str::upper($code))->first();

        if ($asset === null) {
            throw ValidationException::withMessages([
                'code' => 'No existe un activo con ese código.',
            ]);
        }

        if ($asset->isRetired()) {
            throw ValidationException::withMessages([
                'code' => $asset->code.' está dado de baja. Revísalo desde su ficha.',
            ]);
        }

        return $asset;
    }
}
