<?php

namespace App\Http\Controllers;

use App\Enums\InventoryCountResult;
use App\Http\Requests\MarkInventoryCountItemRequest;
use App\Models\InventoryCount;
use App\Models\InventoryCountItem;
use App\Services\InventoryCountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InventoryCountItemController extends Controller
{
    public function __construct(private InventoryCountService $counts) {}

    public function store(MarkInventoryCountItemRequest $request, InventoryCount $count): RedirectResponse
    {
        $item = $this->counts->mark(
            $count,
            $request->validated('code'),
            $request->filled('area_id') ? $request->integer('area_id') : null,
            $request->user(),
        );

        $label = $item->asset?->code.' · '.$item->asset?->name;

        Inertia::flash('toast', $item->result === InventoryCountResult::Encontrado
            ? ['type' => 'success', 'message' => $label.': encontrado.']
            : ['type' => 'warning', 'message' => $label.': fuera de lugar.']);

        return back();
    }

    public function destroy(InventoryCount $count, InventoryCountItem $item): RedirectResponse
    {
        $this->counts->unmark($count, $item);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Marca eliminada.']);

        return back();
    }

    public function transfer(Request $request, InventoryCount $count, InventoryCountItem $item): RedirectResponse
    {
        $this->counts->transferToFoundArea($count, $item, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Traslado registrado.']);

        return back();
    }
}
