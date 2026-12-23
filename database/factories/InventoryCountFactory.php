<?php

namespace Database\Factories;

use App\Enums\InventoryCountStatus;
use App\Models\Branch;
use App\Models\InventoryCount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryCount>
 */
class InventoryCountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'area_id' => null,
            'status' => InventoryCountStatus::Abierto,
            'opened_by' => User::factory(),
            'notes' => null,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => InventoryCountStatus::Cerrado,
            'closed_by' => $attributes['opened_by'],
            'closed_at' => now(),
        ]);
    }
}
