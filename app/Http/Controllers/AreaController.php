<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAreaRequest;
use App\Http\Requests\UpdateAreaRequest;
use App\Models\Area;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class AreaController extends Controller
{
    public function store(StoreAreaRequest $request): RedirectResponse
    {
        Area::query()->create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Área creada.']);

        return to_route('branches.index');
    }

    public function update(UpdateAreaRequest $request, Area $area): RedirectResponse
    {
        $area->update([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Área actualizada.']);

        return to_route('branches.index');
    }

    public function destroy(Area $area): RedirectResponse
    {
        $area->update(['is_active' => false]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Área desactivada.']);

        return to_route('branches.index');
    }
}
