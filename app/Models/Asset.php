<?php

namespace App\Models;

use App\Enums\AssetStatus;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property string|null $serial_number
 * @property string|null $brand
 * @property string|null $model
 * @property AssetStatus $status
 * @property int $branch_id
 * @property int $area_id
 * @property int|null $responsible_id
 * @property Carbon|null $acquired_at
 * @property string|null $notes
 */
#[Fillable([
    'code',
    'name',
    'description',
    'serial_number',
    'brand',
    'model',
    'status',
    'branch_id',
    'area_id',
    'responsible_id',
    'acquired_at',
    'notes',
])]
class Asset extends Model
{
    /** @use HasFactory<AssetFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AssetStatus::class,
            'acquired_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * @return BelongsTo<Responsible, $this>
     */
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(Responsible::class);
    }

    /**
     * @return HasMany<AssetMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(AssetMovement::class);
    }

    /**
     * @return HasMany<AssetImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(AssetImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasOne<AssetImage, $this>
     */
    public function coverImage(): HasOne
    {
        return $this->hasOne(AssetImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function isRetired(): bool
    {
        return $this->status === AssetStatus::DadoDeBaja;
    }
}
