<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBranchRequest;
use App\Http\Requests\UpdateBranchRequest;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BranchController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('branches/Index', [
            'branches' => Branch::query()
                ->with(['areas' => fn ($query) => $query->withCount('assets')->orderBy('name')])
                ->withCount(['areas', 'assets'])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(StoreBranchRequest $request): RedirectResponse
    {
        Branch::query()->create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sucursal creada.']);

        return to_route('branches.index');
    }

    public function update(UpdateBranchRequest $request, Branch $branch): RedirectResponse
    {
        $branch->update([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sucursal actualizada.']);

        return to_route('branches.index');
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        $branch->update(['is_active' => false]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sucursal desactivada.']);

        return to_route('branches.index');
    }
}
