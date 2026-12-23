<?php

namespace App\Http\Controllers;

use App\Enums\AssetStatus;
use App\Http\Requests\UpdateAssetStatusRequest;
use App\Models\Asset;
use App\Services\AssetMovementService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class AssetStatusController extends Controller
{
    public function store(UpdateAssetStatusRequest $request, Asset $asset, AssetMovementService $movements): RedirectResponse
    {
        $status = AssetStatus::from($request->validated('status'));

        $movements->changeStatus(
            $asset,
            $status,
            $request->validated('responsible_id'),
            $request->validated('notes'),
            $request->user(),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $status === AssetStatus::DadoDeBaja ? 'Activo dado de baja.' : 'Estado actualizado.',
        ]);

        return to_route('assets.show', $asset);
    }
}
