<?php

namespace App\Services;

use App\Enums\AssetMovementType;
use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AssetMovementService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $user): Asset
    {
        return DB::transaction(function () use ($data, $user): Asset {
            $asset = Asset::query()->create([
                ...$data,
                'code' => 'TMP-'.Str::uuid(),
            ]);

            $asset->update([
                'code' => sprintf('ACT-%06d', $asset->id),
            ]);

            $asset->movements()->create([
                'user_id' => $user->id,
                'type' => AssetMovementType::Alta,
                'to_branch_id' => $asset->branch_id,
                'to_area_id' => $asset->area_id,
                'to_responsible_id' => $asset->responsible_id,
                'to_status' => $asset->status,
                'notes' => $data['notes'] ?? null,
            ]);

            return $asset->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDetails(Asset $asset, array $data): Asset
    {
        $asset->update($data);

        return $asset->refresh();
    }

    /**
     * @param  array{branch_id: int, area_id: int, responsible_id?: int|null, notes?: string|null}  $data
     */
    public function transfer(Asset $asset, array $data, User $user): Asset
    {
        return DB::transaction(function () use ($asset, $data, $user): Asset {
            $asset = Asset::query()->lockForUpdate()->findOrFail($asset->id);

            if ($asset->isRetired()) {
                throw ValidationException::withMessages([
                    'asset' => 'Un activo dado de baja no admite traslados ni reasignaciones.',
                ]);
            }

            $fromBranchId = $asset->branch_id;
            $fromAreaId = $asset->area_id;
            $fromResponsibleId = $asset->responsible_id;
            $fromStatus = $asset->status;
            $responsibleId = $data['responsible_id'] ?? null;
            $locationChanged = $fromBranchId !== (int) $data['branch_id']
                || $fromAreaId !== (int) $data['area_id'];

            $status = $asset->status;

            if ($responsibleId !== null && $status === AssetStatus::Disponible) {
                $status = AssetStatus::Asignado;
            }

            if ($responsibleId === null && $status === AssetStatus::Asignado) {
                $status = AssetStatus::Disponible;
            }

            $asset->update([
                'branch_id' => $data['branch_id'],
                'area_id' => $data['area_id'],
                'responsible_id' => $responsibleId,
                'status' => $status,
            ]);

            $asset->movements()->create([
                'user_id' => $user->id,
                'type' => $locationChanged ? AssetMovementType::Traslado : AssetMovementType::Asignacion,
                'from_branch_id' => $fromBranchId,
                'to_branch_id' => $asset->branch_id,
                'from_area_id' => $fromAreaId,
                'to_area_id' => $asset->area_id,
                'from_responsible_id' => $fromResponsibleId,
                'to_responsible_id' => $asset->responsible_id,
                'from_status' => $fromStatus,
                'to_status' => $asset->status,
                'notes' => $data['notes'] ?? null,
            ]);

            return $asset->refresh();
        });
    }

    public function changeStatus(Asset $asset, AssetStatus $status, ?int $responsibleId, ?string $notes, User $user): Asset
    {
        return DB::transaction(function () use ($asset, $status, $responsibleId, $notes, $user): Asset {
            $asset = Asset::query()->lockForUpdate()->findOrFail($asset->id);

            if ($asset->isRetired()) {
                throw ValidationException::withMessages([
                    'status' => 'Un activo dado de baja no admite cambios de estado.',
                ]);
            }

            $nextResponsibleId = match ($status) {
                AssetStatus::Asignado => $responsibleId ?? $asset->responsible_id,
                AssetStatus::Disponible => null,
                default => $asset->responsible_id,
            };

            if ($status === AssetStatus::Asignado && $nextResponsibleId === null) {
                throw ValidationException::withMessages([
                    'responsible_id' => 'Un activo asignado requiere un responsable.',
                ]);
            }

            $fromStatus = $asset->status;
            $fromResponsibleId = $asset->responsible_id;

            $asset->update([
                'status' => $status,
                'responsible_id' => $nextResponsibleId,
            ]);

            $asset->movements()->create([
                'user_id' => $user->id,
                'type' => $status === AssetStatus::DadoDeBaja
                    ? AssetMovementType::Baja
                    : AssetMovementType::CambioEstado,
                'from_branch_id' => $asset->branch_id,
                'to_branch_id' => $asset->branch_id,
                'from_area_id' => $asset->area_id,
                'to_area_id' => $asset->area_id,
                'from_responsible_id' => $fromResponsibleId,
                'to_responsible_id' => $asset->responsible_id,
                'from_status' => $fromStatus,
                'to_status' => $asset->status,
                'notes' => $notes,
            ]);

            return $asset->refresh();
        });
    }
}
