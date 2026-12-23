<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AssetImageService
{
    public const MAX_IMAGES = 8;

    public const DISK = 'local';

    /**
     * @param  array<int, UploadedFile>|UploadedFile|null  $files
     */
    public function storeMany(Asset $asset, array|UploadedFile|null $files): void
    {
        $uploads = $this->normalizeFiles($files);

        if ($uploads === []) {
            return;
        }

        $sortOrder = (int) $asset->images()->max('sort_order');

        foreach ($uploads as $file) {
            $sortOrder++;

            $asset->images()->create([
                'path' => $file->store('assets/'.$asset->id, self::DISK),
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size' => $file->getSize(),
                'sort_order' => $sortOrder,
            ]);
        }
    }

    public function delete(AssetImage $image): void
    {
        Storage::disk(self::DISK)->delete($image->path);
        $image->delete();
    }

    /**
     * @param  array<int, UploadedFile>|UploadedFile|null  $files
     * @return list<UploadedFile>
     */
    private function normalizeFiles(array|UploadedFile|null $files): array
    {
        if ($files instanceof UploadedFile) {
            return [$files];
        }

        if ($files === null) {
            return [];
        }

        return array_values($files);
    }
}
