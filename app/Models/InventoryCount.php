<?php

namespace App\Models;

use App\Enums\InventoryCountStatus;
use Database\Factories\InventoryCountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $branch_id
 * @property int|null $area_id
 * @property InventoryCountStatus $status
 * @property int $opened_by
 * @property int|null $closed_by
 * @property Carbon|null $closed_at
 * @property string|null $notes
 */
#[Fillable([
    'branch_id',
    'area_id',
    'status',
    'opened_by',
    'closed_by',
    'closed_at',
    'notes',
])]
class InventoryCount extends Model
{
    /** @use HasFactory<InventoryCountFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => InventoryCountStatus::class,
            'closed_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /**
     * @return HasMany<InventoryCountItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InventoryCountItem::class);
    }

    public function isOpen(): bool
    {
        return $this->status === InventoryCountStatus::Abierto;
    }
}
