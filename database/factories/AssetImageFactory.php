<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\AssetImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetImage>
 */
class AssetImageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'path' => 'assets/'.fake()->uuid().'.jpg',
            'original_name' => 'foto.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 1024,
            'sort_order' => 1,
        ];
    }
}
