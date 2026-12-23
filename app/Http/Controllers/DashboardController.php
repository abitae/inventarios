<?php

namespace App\Http\Controllers;

use App\Enums\AssetMovementType;
use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\Branch;
use App\Models\Category;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const WARRANTY_DAYS = 30;

    public function __invoke(): Response
    {
        $statusCounts = Asset::query()
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusTotals = collect(AssetStatus::cases())->map(fn (AssetStatus $status) => [
            'value' => $status->value,
            'label' => $status->label(),
            'total' => (int) ($statusCounts[$status->value] ?? 0),
        ]);

        $movementCounts = AssetMovement::query()
            ->toBase()
            ->selectRaw('type, count(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $movementTotals = collect(AssetMovementType::cases())->map(fn (AssetMovementType $type) => [
            'value' => $type->value,
            'label' => $type->label(),
            'total' => (int) ($movementCounts[$type->value] ?? 0),
        ]);

        $branchTotals = Branch::query()
            ->withCount('assets')
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $recentMovements = AssetMovement::query()
            ->with([
                'asset:id,code,name',
                'user:id,name',
                'toBranch:id,name',
                'toArea:id,name',
                'toResponsible:id,name',
            ])
            ->latest('created_at')
            ->latest('id')
            ->limit(8)
            ->get();

        $categoryTotals = Category::query()
            ->withCount('assets')
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $activeAssets = Asset::query()->where('status', '!=', AssetStatus::DadoDeBaja);
        $today = now(config('app.display_timezone'))->toDateString();
        $warrantyLimit = now(config('app.display_timezone'))->addDays(self::WARRANTY_DAYS)->toDateString();

        $expiringWarranties = (clone $activeAssets)
            ->whereDate('warranty_expires_at', '>=', $today)
            ->whereDate('warranty_expires_at', '<=', $warrantyLimit);

        return Inertia::render('Dashboard', [
            'statusTotals' => $statusTotals,
            'movementTotals' => $movementTotals,
            'branchTotals' => $branchTotals,
            'recentMovements' => $recentMovements,
            'categoryTotals' => $categoryTotals,
            'uncategorizedTotal' => Asset::query()->whereNull('category_id')->count(),
            'totalValue' => (string) ((clone $activeAssets)->sum('purchase_cost') ?: 0),
            'expiringWarrantyTotal' => (clone $expiringWarranties)->count(),
            'expiringWarranties' => $expiringWarranties
                ->orderBy('warranty_expires_at')
                ->orderBy('id')
                ->limit(8)
                ->get(['id', 'code', 'name', 'warranty_expires_at']),
            'assetTotal' => (int) $statusCounts->sum(),
        ]);
    }
}
