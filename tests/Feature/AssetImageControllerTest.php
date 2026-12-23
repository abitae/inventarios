<?php

use App\Enums\AssetStatus;
use App\Models\Area;
use App\Models\Asset;
use App\Models\AssetImage;
use App\Models\Branch;
use App\Models\User;
use App\Services\AssetImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to login when viewing an asset image', function () {
    $asset = Asset::factory()->create();
    $image = AssetImage::factory()->for($asset)->create();

    $this->get(route('assets.images.show', [$asset, $image]))
        ->assertRedirect(route('login'));
});

test('creating an asset stores uploaded images', function () {
    Storage::fake(AssetImageService::DISK);

    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    $area = Area::factory()->for($branch)->create();

    $this->actingAs($user)
        ->post(route('assets.store'), [
            'name' => 'Laptop Dell',
            'status' => AssetStatus::Disponible->value,
            'branch_id' => $branch->id,
            'area_id' => $area->id,
            'images' => [
                UploadedFile::fake()->image('frente.jpg'),
                UploadedFile::fake()->image('serie.png'),
            ],
        ])
        ->assertRedirect();

    $asset = Asset::query()->firstOrFail();
    $image = $asset->images()->firstOrFail();

    $this->assertDatabaseCount('asset_images', 2);
    $this->assertDatabaseHas('asset_images', [
        'asset_id' => $asset->id,
        'original_name' => 'frente.jpg',
    ]);

    Storage::disk(AssetImageService::DISK)->assertExists($image->path);
});

test('asset image uploads must be images', function () {
    Storage::fake(AssetImageService::DISK);

    $user = User::factory()->create();
    $branch = Branch::factory()->create();
    $area = Area::factory()->for($branch)->create();

    $this->actingAs($user)
        ->from(route('assets.index'))
        ->post(route('assets.store'), [
            'name' => 'Laptop Dell',
            'status' => AssetStatus::Disponible->value,
            'branch_id' => $branch->id,
            'area_id' => $area->id,
            'images' => [
                UploadedFile::fake()->create('manual.pdf', 100, 'application/pdf'),
            ],
        ])
        ->assertRedirect(route('assets.index'))
        ->assertSessionHasErrors(['images.0' => 'Cada archivo debe ser una imagen.']);

    $this->assertDatabaseCount('assets', 0);
});

test('an asset cannot store more than eight images', function () {
    Storage::fake(AssetImageService::DISK);

    $user = User::factory()->create();
    $asset = Asset::factory()->create();
    AssetImage::factory()->for($asset)->count(8)->create();

    $this->actingAs($user)
        ->from(route('assets.show', $asset))
        ->post(route('assets.images.store', $asset), [
            'images' => [UploadedFile::fake()->image('extra.jpg')],
        ])
        ->assertRedirect(route('assets.show', $asset))
        ->assertSessionHasErrors(['images' => 'Cada activo admite hasta 8 imágenes.']);

    $this->assertDatabaseCount('asset_images', 8);
});

test('authenticated users can add images to an existing asset', function () {
    Storage::fake(AssetImageService::DISK);

    $user = User::factory()->create();
    $asset = Asset::factory()->create();

    $this->actingAs($user)
        ->post(route('assets.images.store', $asset), [
            'images' => [UploadedFile::fake()->image('detalle.webp')],
        ])
        ->assertRedirect(route('assets.show', $asset));

    $this->assertDatabaseHas('asset_images', [
        'asset_id' => $asset->id,
        'original_name' => 'detalle.webp',
    ]);
});

test('authenticated users can view an asset image', function () {
    Storage::fake(AssetImageService::DISK);

    $user = User::factory()->create();
    $asset = Asset::factory()->create();
    $path = UploadedFile::fake()->image('frente.jpg')->store('assets/'.$asset->id, AssetImageService::DISK);
    $image = AssetImage::factory()->for($asset)->create([
        'path' => $path,
        'original_name' => 'frente.jpg',
    ]);

    $this->actingAs($user)
        ->get(route('assets.images.show', [$asset, $image]))
        ->assertOk()
        ->assertHeader('content-type', 'image/jpeg');
});

test('an image cannot be viewed through a different asset', function () {
    $user = User::factory()->create();
    $asset = Asset::factory()->create();
    $otherAsset = Asset::factory()->create();
    $image = AssetImage::factory()->for($asset)->create();

    $this->actingAs($user)
        ->get(route('assets.images.show', [$otherAsset, $image]))
        ->assertNotFound();
});

test('authenticated users can delete an asset image', function () {
    Storage::fake(AssetImageService::DISK);

    $user = User::factory()->create();
    $asset = Asset::factory()->create();
    $path = UploadedFile::fake()->image('frente.jpg')->store('assets/'.$asset->id, AssetImageService::DISK);
    $image = AssetImage::factory()->for($asset)->create([
        'path' => $path,
    ]);

    $this->actingAs($user)
        ->delete(route('assets.images.destroy', [$asset, $image]))
        ->assertRedirect(route('assets.show', $asset));

    $this->assertDatabaseMissing('asset_images', ['id' => $image->id]);
    Storage::disk(AssetImageService::DISK)->assertMissing($path);
});

test('asset show includes uploaded images', function () {
    $user = User::factory()->create();
    $asset = Asset::factory()->create();
    $image = AssetImage::factory()->for($asset)->create([
        'original_name' => 'frente.jpg',
    ]);

    $this->actingAs($user)
        ->get(route('assets.show', $asset))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('assets/Show')
            ->has('asset.images', 1)
            ->where('asset.images.0.original_name', 'frente.jpg')
            ->where('asset.images.0.url', route('assets.images.show', [$asset, $image])),
        );
});
