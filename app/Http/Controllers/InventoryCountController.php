<?php

namespace App\Http\Controllers;

use App\Enums\InventoryCountResult;
use App\Http\Requests\StoreInventoryCountRequest;
use App\Models\Area;
use App\Models\Branch;
use App\Models\InventoryCount;
use App\Services\InventoryCountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InventoryCountController extends Controller
{
    public function __construct(private InventoryCountService $counts) {}

    public function index(): Response
    {
        return Inertia::render('counts/Index', [
            'counts' => InventoryCount::query()
                ->with(['branch:id,name', 'area:id,name', 'opener:id,name'])
                ->withCount([
                    'items as expected_count' => fn ($query) => $query->where('is_expected', true),
                    'items as marked_count' => fn ($query) => $query->whereNotNull('marked_at'),
                ])
                ->latest('id')
                ->paginate(20),
            'branches' => Branch::query()->active()->orderBy('name')->get(['id', 'name']),
            'areas' => Area::query()->active()->orderBy('name')->get(['id', 'branch_id', 'name']),
        ]);
    }

    public function store(StoreInventoryCountRequest $request): RedirectResponse
    {
        $count = $this->counts->open([
            'branch_id' => $request->integer('branch_id'),
            'area_id' => $request->filled('area_id') ? $request->integer('area_id') : null,
            'notes' => $request->validated('notes'),
        ], $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Conteo abierto.']);

        return to_route('counts.show', $count);
    }

    public function show(Request $request, InventoryCount $count): Response
    {
        $result = $request->enum('result', InventoryCountResult::class);
        $totals = $count->items()
            ->toBase()
            ->selectRaw('result, count(*) as total')
            ->groupBy('result')
            ->pluck('total', 'result');

        return Inertia::render('counts/Show', [
            'count' => $count->load(['branch:id,name', 'area:id,name', 'opener:id,name', 'closer:id,name']),
            'totals' => collect(InventoryCountResult::cases())
                ->mapWithKeys(fn (InventoryCountResult $case) => [$case->value => (int) ($totals[$case->value] ?? 0)]),
            'items' => $count->items()
                ->with([
                    'asset:id,code,name,branch_id,area_id,status',
                    'expectedBranch:id,name',
                    'expectedArea:id,name',
                    'foundArea:id,name',
                    'marker:id,name',
                ])
                ->when($result, fn ($query) => $query->where('result', $result))
                ->orderByDesc('marked_at')
                ->orderBy('id')
                ->paginate(50)
                ->withQueryString(),
            'result' => $result?->value,
            'areas' => Area::query()
                ->active()
                ->where('branch_id', $count->branch_id)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function close(Request $request, InventoryCount $count): RedirectResponse
    {
        $this->counts->close($count, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Conteo cerrado.']);

        return to_route('counts.show', $count);
    }
}
