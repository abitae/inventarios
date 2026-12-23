<?php

namespace App\Http\Controllers;

use App\Enums\AssetMovementType;
use App\Http\Requests\MovementReportRequest;
use App\Models\AssetMovement;
use App\Models\Branch;
use App\Models\Responsible;
use App\Models\User;
use App\Support\XlsxWorkbook;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MovementReportController extends Controller
{
    private const MAX_EXPORT_ROWS = 10000;

    private const RELATIONS = [
        'asset:id,code,name',
        'user:id,name',
        'fromBranch:id,name',
        'toBranch:id,name',
        'fromArea:id,name',
        'toArea:id,name',
        'fromResponsible:id,name',
        'toResponsible:id,name',
    ];

    public function index(MovementReportRequest $request): Response
    {
        return Inertia::render('reports/Movements', [
            'movements' => AssetMovement::query()
                ->filter($request->validated())
                ->with(self::RELATIONS)
                ->latest('created_at')
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'filters' => $request->validated(),
            'types' => collect(AssetMovementType::cases())->map(fn (AssetMovementType $type) => [
                'value' => $type->value,
                'label' => $type->label(),
            ]),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'responsibles' => Responsible::query()->orderBy('name')->get(['id', 'name']),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function export(MovementReportRequest $request, XlsxWorkbook $workbook): BinaryFileResponse
    {
        $query = AssetMovement::query()->filter($request->validated());

        if ($query->count() > self::MAX_EXPORT_ROWS) {
            throw ValidationException::withMessages([
                'date_from' => 'El reporte supera '.self::MAX_EXPORT_ROWS.' movimientos. Reduce el rango de fechas.',
            ])->redirectTo(route('reports.movements', $request->validated()));
        }

        $rows = [];
        $movements = $query->with(self::RELATIONS)->latest('created_at')->latest('id')->lazy();

        foreach ($movements as $movement) {
            $rows[] = [
                $movement->created_at->setTimezone(config('app.display_timezone'))->format('d/m/Y H:i'),
                $movement->type->label(),
                $movement->asset?->code,
                $movement->asset?->name,
                $movement->fromBranch?->name,
                $movement->fromArea?->name,
                $movement->fromResponsible?->name,
                $movement->from_status?->label(),
                $movement->toBranch?->name,
                $movement->toArea?->name,
                $movement->toResponsible?->name,
                $movement->to_status?->label(),
                $movement->user?->name,
                $movement->notes,
            ];
        }

        $path = tempnam(sys_get_temp_dir(), 'movimientos');

        if ($path === false) {
            abort(500, 'No se pudo preparar el archivo Excel.');
        }

        $workbook->write($path, [
            'fecha', 'tipo', 'codigo', 'activo',
            'sucursal_origen', 'area_origen', 'responsable_origen', 'estado_origen',
            'sucursal_destino', 'area_destino', 'responsable_destino', 'estado_destino',
            'usuario', 'notas',
        ], $rows);

        return response()
            ->download($path, 'movimientos.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }
}
