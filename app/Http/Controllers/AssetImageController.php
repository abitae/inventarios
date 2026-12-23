<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAssetImagesRequest;
use App\Models\Asset;
use App\Models\AssetImage;
use App\Services\AssetImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetImageController extends Controller
{
    public function __construct(private AssetImageService $images) {}

    public function store(StoreAssetImagesRequest $request, Asset $asset): RedirectResponse
    {
        $this->images->storeMany($asset, $request->file('images'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Imágenes guardadas.']);

        return to_route('assets.show', $asset);
    }

    public function show(Asset $asset, AssetImage $image): StreamedResponse
    {
        abort_unless(Storage::disk(AssetImageService::DISK)->exists($image->path), 404);

        return Storage::disk(AssetImageService::DISK)->response(
            $image->path,
            $image->original_name,
            ['Cache-Control' => 'private, max-age=3600'],
        );
    }

    public function destroy(Asset $asset, AssetImage $image): RedirectResponse
    {
        $this->images->delete($image);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Imagen eliminada.']);

        return to_route('assets.show', $asset);
    }
}
