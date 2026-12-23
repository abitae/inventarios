<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreResponsibleRequest;
use App\Http\Requests\UpdateResponsibleRequest;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Responsible;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ResponsibleController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('responsibles/Index', [
            'responsibles' => Responsible::query()
                ->with(['branch:id,name', 'area:id,name'])
                ->withCount('assets')
                ->orderBy('name')
                ->get(),
            ...$this->formOptions(),
        ]);
    }

    public function show(Responsible $responsible): Response
    {
        return Inertia::render('responsibles/Show', [
            'responsible' => $responsible->load(['branch:id,name', 'area:id,name']),
            'assets' => $responsible->assets()
                ->with(['branch:id,name', 'area:id,name', 'category:id,name'])
                ->orderBy('code')
                ->get(),
        ]);
    }

    public function store(StoreResponsibleRequest $request): RedirectResponse
    {
        Responsible::query()->create([
            ...$request->safe()->only(['name', 'email', 'phone', 'branch_id', 'area_id']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Responsable creado.']);

        return to_route('responsibles.index');
    }

    public function update(UpdateResponsibleRequest $request, Responsible $responsible): RedirectResponse
    {
        $responsible->update([
            ...$request->safe()->only(['name', 'email', 'phone', 'branch_id', 'area_id']),
            'is_active' => $request->boolean('is_active'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Responsable actualizado.']);

        return to_route('responsibles.index');
    }

    public function destroy(Responsible $responsible): RedirectResponse
    {
        $responsible->update(['is_active' => false]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Responsable desactivado.']);

        return to_route('responsibles.index');
    }

    /**
     * @return array{branches: mixed, areas: mixed}
     */
    private function formOptions(): array
    {
        return [
            'branches' => Branch::query()
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'is_active']),
            'areas' => Area::query()
                ->orderBy('name')
                ->get(['id', 'branch_id', 'name', 'code', 'is_active']),
        ];
    }
}
