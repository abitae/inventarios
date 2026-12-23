<?php

namespace App\Http\Controllers;

use App\Enums\AssetStatus;
use App\Http\Requests\StoreAssetRequest;
use App\Http\Requests\UpdateAssetRequest;
use App\Models\Area;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\Responsible;
use App\Services\AssetImageService;
use App\Services\AssetMovementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AssetController extends Controller
{
    public function __construct(
        private AssetMovementService $movements,
        private AssetImageService $images,
    ) {}

    public function index(Request $request): Response
    {
        $assets = Asset::query()
            ->with(['branch:id,name', 'area:id,name', 'responsible:id,name', 'coverImage', 'images'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();

                $query->where(function ($inner) use ($search): void {
                    $inner->where('code', 'like', '%'.$search.'%')
                        ->orWhere('name', 'like', '%'.$search.'%');
                });
            })
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('area_id'), fn ($query) => $query->where('area_id', $request->integer('area_id')))
            ->when($request->filled('responsible_id'), fn ($query) => $query->where('responsible_id', $request->integer('responsible_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->orderBy('code')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('assets/Index', [
            'assets' => $assets,
            'filters' => $request->only(['search', 'branch_id', 'area_id', 'responsible_id', 'status']),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'areas' => Area::query()->orderBy('name')->get(['id', 'branch_id', 'name']),
            'responsibles' => Responsible::query()->orderBy('name')->get(['id', 'name']),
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

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Activo creado.']);

        return to_route('assets.show', $asset);
    }

    public function show(Asset $asset): Response
    {
        $asset->load([
            'branch:id,name,code',
            'area:id,name,code',
            'responsible:id,name',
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
            ...$this->formOptions($asset),
        ]);
    }

    public function update(UpdateAssetRequest $request, Asset $asset): RedirectResponse
    {
        $this->movements->updateDetails($asset, $request->safe()->except('images'));
        $this->images->storeMany($asset, $request->file('images'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Activo actualizado.']);

        return to_route('assets.show', $asset);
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
            'statuses' => collect(AssetStatus::cases())->map(fn (AssetStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ]),
        ];
    }
}
