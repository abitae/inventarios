<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransferAssetRequest;
use App\Models\Asset;
use App\Services\AssetMovementService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class AssetTransferController extends Controller
{
    public function store(TransferAssetRequest $request, Asset $asset, AssetMovementService $movements): RedirectResponse
    {
        $movements->transfer($asset, [
            'branch_id' => $request->integer('branch_id'),
            'area_id' => $request->integer('area_id'),
            'responsible_id' => $request->filled('responsible_id') ? $request->integer('responsible_id') : null,
            'notes' => $request->validated('notes'),
        ], $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Traslado registrado.']);

        return to_route('assets.show', $asset);
    }
}
