<?php

namespace App\Models;

use App\Enums\InventoryCountResult;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $inventory_count_id
 * @property int $asset_id
 * @property bool $is_expected
 * @property int $expected_branch_id
 * @property int $expected_area_id
 * @property int|null $found_area_id
 * @property InventoryCountResult $result
 * @property int|null $marked_by
 * @property Carbon|null $marked_at
 */
#[Fillable([
    'inventory_count_id',
    'asset_id',
    'is_expected',
    'expected_branch_id',
    'expected_area_id',
    'found_area_id',
    'result',
    'marked_by',
    'marked_at',
])]
class InventoryCountItem extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_expected' => 'boolean',
            'result' => InventoryCountResult::class,
            'marked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<InventoryCount, $this>
     */
    public function inventoryCount(): BelongsTo
    {
        return $this->belongsTo(InventoryCount::class);
    }

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function expectedBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'expected_branch_id');
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function expectedArea(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'expected_area_id');
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function foundArea(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'found_area_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
