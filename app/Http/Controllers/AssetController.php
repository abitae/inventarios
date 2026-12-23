<?php

namespace App\Http\Controllers;

use App\Enums\AssetStatus;
use App\Enums\InventoryCountStatus;
use App\Http\Requests\StoreAssetRequest;
use App\Http\Requests\UpdateAssetRequest;
use App\Models\Area;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\Category;
use App\Models\InventoryCount;
use App\Models\Responsible;
use App\Services\AssetImageService;
use App\Services\AssetMovementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AssetController extends Controller
{
    public const FILTERS = ['search', 'branch_id', 'area_id', 'responsible_id', 'category_id', 'status'];

    public function __construct(
        private AssetMovementService $movements,
        private AssetImageService $images,
    ) {}

    public function index(Request $request): Response
    {
        $filters = array_filter($request->only(self::FILTERS), is_scalar(...));

        $assets = Asset::query()
            ->with(['branch:id,name', 'area:id,name', 'responsible:id,name', 'category:id,name', 'coverImage', 'images'])
            ->filter($filters)
            ->orderBy('code')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('assets/Index', [
            'assets' => $assets,
            'filters' => $filters,
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'areas' => Area::query()->orderBy('name')->get(['id', 'branch_id', 'name']),
            'responsibles' => Responsible::query()->orderBy('name')->get(['id', 'name']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => collect(AssetStatus::cases())->map(fn (AssetStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ]),
            'formOptions' => $this->formOptions(),
        ]);
    }

    public function store(StoreAssetRequest $request): RedirectResponse
    {
        $asset = $this->movements->create($request->safe()->except('images'), $request->user());
        $this->images->storeMany($asset, $request->file('images'));

        $this->flashSaved($asset, 'Activo creado.');

        return to_route('assets.show', $asset);
    }

    public function show(Asset $asset): Response
    {
        $asset->load([
            'branch:id,name,code',
            'area:id,name,code',
            'responsible:id,name',
            'category:id,name',
            'images',
            'movements' => fn ($query) => $query
                ->with([
                    'user:id,name',
                    'fromBranch:id,name',
                    'toBranch:id,name',
                    'fromArea:id,name',
                    'toArea:id,name',
                    'fromResponsible:id,name',
                    'toResponsible:id,name',
                ])
                ->latest('created_at')
                ->latest('id'),
        ]);

        return Inertia::render('assets/Show', [
            'asset' => $asset,
            'openCounts' => InventoryCount::query()
                ->where('status', InventoryCountStatus::Abierto)
                ->with(['branch:id,name', 'area:id,name'])
                ->latest('id')
                ->get(['id', 'branch_id', 'area_id']),
            ...$this->formOptions($asset),
        ]);
    }

    public function update(UpdateAssetRequest $request, Asset $asset): RedirectResponse
    {
        $this->movements->updateDetails($asset, $request->safe()->except('images'));
        $this->images->storeMany($asset, $request->file('images'));

        $this->flashSaved($asset, 'Activo actualizado.');

        return to_route('assets.show', $asset);
    }

    private function flashSaved(Asset $asset, string $message): void
    {
        $warning = $this->movements->serialNumberWarning($asset);

        Inertia::flash('toast', [
            'type' => $warning === null ? 'success' : 'warning',
            'message' => trim($message.' '.$warning),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(?Asset $asset = null): array
    {
        return [
            'branches' => Branch::query()
                ->where(fn ($query) => $query->active()->when(
                    $asset?->branch_id,
                    fn ($inner) => $inner->orWhere('id', $asset->branch_id),
                ))
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
            'areas' => Area::query()
                ->where(fn ($query) => $query->active()->when(
                    $asset?->area_id,
                    fn ($inner) => $inner->orWhere('id', $asset->area_id),
                ))
                ->orderBy('name')
                ->get(['id', 'branch_id', 'name', 'code']),
            'responsibles' => Responsible::query()
                ->where(fn ($query) => $query->active()->when(
                    $asset?->responsible_id,
                    fn ($inner) => $inner->orWhere('id', $asset->responsible_id),
                ))
                ->orderBy('name')
                ->get(['id', 'name', 'branch_id', 'area_id']),
            'categories' => Category::query()
                ->where(fn ($query) => $query->active()->when(
                    $asset?->category_id,
                    fn ($inner) => $inner->orWhere('id', $asset->category_id),
                ))
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
            'statuses' => collect(AssetStatus::cases())->map(fn (AssetStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ]),
        ];
    }
}
