<?php

namespace App\Models;

use Database\Factories\AssetImageFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $asset_id
 * @property string $path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size
 * @property int $sort_order
 * @property-read string $url
 */
#[Fillable([
    'asset_id',
    'path',
    'original_name',
    'mime_type',
    'size',
    'sort_order',
])]
#[Hidden(['path'])]
#[Appends(['url'])]
class AssetImage extends Model
{
    /** @use HasFactory<AssetImageFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function url(): Attribute
    {
        return Attribute::get(fn (): string => route('assets.images.show', [$this->asset_id, $this->id]));
    }
}
