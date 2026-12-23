<?php

namespace App\Models;

use App\Enums\AssetStatus;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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
 * @property int|null $category_id
 * @property AssetStatus $status
 * @property int $branch_id
 * @property int $area_id
 * @property int|null $responsible_id
 * @property Carbon|null $acquired_at
 * @property string|null $purchase_cost
 * @property string|null $supplier
 * @property string|null $invoice_number
 * @property Carbon|null $warranty_expires_at
 * @property string|null $notes
 */
#[Fillable([
    'code',
    'name',
    'description',
    'serial_number',
    'brand',
    'model',
    'category_id',
    'status',
    'branch_id',
    'area_id',
    'responsible_id',
    'acquired_at',
    'purchase_cost',
    'supplier',
    'invoice_number',
    'warranty_expires_at',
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
            'purchase_cost' => 'decimal:2',
            'warranty_expires_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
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

    /**
     * @param  Builder<Asset>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Asset>
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): Builder
    {
        $filters = array_filter($filters, fn (mixed $value): bool => is_scalar($value) && filled($value));
        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->whereAny(['code', 'name', 'serial_number', 'brand', 'model'], 'like', '%'.$search.'%');
        }

        foreach (['branch_id', 'area_id', 'responsible_id', 'category_id'] as $column) {
            if (isset($filters[$column])) {
                $query->where($column, (int) $filters[$column]);
            }
        }

        if (isset($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        return $query;
    }

    public function isRetired(): bool
    {
        return $this->status === AssetStatus::DadoDeBaja;
    }
}
