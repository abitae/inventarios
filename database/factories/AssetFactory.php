<?php

namespace Database\Factories;

use App\Enums\AssetStatus;
use App\Models\Area;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\Responsible;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'ACT-'.fake()->unique()->numerify('######'),
            'name' => fake()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'serial_number' => fake()->optional()->bothify('SN-########'),
            'brand' => fake()->optional()->company(),
            'model' => fake()->optional()->bothify('MOD-###'),
            'status' => AssetStatus::Disponible,
            'branch_id' => Branch::factory(),
            'area_id' => fn (array $attributes) => Area::factory()->create([
                'branch_id' => $attributes['branch_id'],
            ])->id,
            'responsible_id' => null,
            'acquired_at' => fake()->optional()->date(),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function assigned(?Responsible $responsible = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AssetStatus::Asignado,
            'responsible_id' => $responsible === null ? Responsible::factory() : $responsible->id,
        ]);
    }

    public function retired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AssetStatus::DadoDeBaja,
        ]);
    }
}
