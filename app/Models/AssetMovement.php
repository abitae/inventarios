<?php

namespace App\Models;

use App\Enums\AssetMovementType;
use App\Enums\AssetStatus;
use Database\Factories\AssetMovementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property AssetMovementType $type
 * @property AssetStatus|null $from_status
 * @property AssetStatus|null $to_status
 */
#[Fillable([
    'asset_id',
    'user_id',
    'type',
    'from_branch_id',
    'to_branch_id',
    'from_area_id',
    'to_area_id',
    'from_responsible_id',
    'to_responsible_id',
    'from_status',
    'to_status',
    'notes',
])]
class AssetMovement extends Model
{
    /** @use HasFactory<AssetMovementFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AssetMovementType::class,
            'from_status' => AssetStatus::class,
            'to_status' => AssetStatus::class,
        ];
    }

    /**
     * Dates are calendar days in the display timezone; records are stored in UTC.
     *
     * @param  Builder<AssetMovement>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<AssetMovement>
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): Builder
    {
        $timezone = config('app.display_timezone');

        return $query
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query
                ->where('created_at', '>=', Carbon::parse($date, $timezone)->startOfDay()->utc()))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query
                ->where('created_at', '<', Carbon::parse($date, $timezone)->addDay()->startOfDay()->utc()))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filters['user_id'] ?? null, fn (Builder $query, int|string $id) => $query->where('user_id', $id))
            ->when($filters['branch_id'] ?? null, fn (Builder $query, int|string $id) => $query
                ->whereAny(['from_branch_id', 'to_branch_id'], $id))
            ->when($filters['responsible_id'] ?? null, fn (Builder $query, int|string $id) => $query
                ->whereAny(['from_responsible_id', 'to_responsible_id'], $id));
    }

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function fromBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function toBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function fromArea(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'from_area_id');
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function toArea(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'to_area_id');
    }

    /**
     * @return BelongsTo<Responsible, $this>
     */
    public function fromResponsible(): BelongsTo
    {
        return $this->belongsTo(Responsible::class, 'from_responsible_id');
    }

    /**
     * @return BelongsTo<Responsible, $this>
     */
    public function toResponsible(): BelongsTo
    {
        return $this->belongsTo(Responsible::class, 'to_responsible_id');
    }
}
