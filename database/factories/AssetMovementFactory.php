<?php

namespace Database\Factories;

use App\Enums\AssetMovementType;
use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetMovement>
 */
class AssetMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'user_id' => User::factory(),
            'type' => AssetMovementType::Alta,
            'from_branch_id' => null,
            'to_branch_id' => fn (array $attributes) => Asset::query()->whereKey($attributes['asset_id'])->value('branch_id'),
            'from_area_id' => null,
            'to_area_id' => fn (array $attributes) => Asset::query()->whereKey($attributes['asset_id'])->value('area_id'),
            'from_responsible_id' => null,
            'to_responsible_id' => fn (array $attributes) => Asset::query()->whereKey($attributes['asset_id'])->value('responsible_id'),
            'from_status' => null,
            'to_status' => AssetStatus::Disponible,
            'notes' => null,
        ];
    }
}
