<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportAssetsRequest;
use App\Services\AssetSpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AssetSpreadsheetController extends Controller
{
    public function __construct(private AssetSpreadsheetService $spreadsheets) {}

    public function export(Request $request): BinaryFileResponse
    {
        $path = $this->temporaryPath('activos');
        $this->spreadsheets->export(
            $request->only(AssetController::FILTERS),
            $path,
        );

        return response()
            ->download($path, 'activos.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function template(): BinaryFileResponse
    {
        $path = $this->temporaryPath('plantilla-activos');
        $this->spreadsheets->template($path);

        return response()
            ->download($path, 'plantilla-activos.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function import(ImportAssetsRequest $request): RedirectResponse
    {
        $path = $request->file('file')?->getRealPath();

        if ($path === false || $path === null) {
            return back()->withErrors(['file' => 'El archivo Excel no se pudo leer.']);
        }

        $result = $this->spreadsheets->import($path, $request->user());

        Inertia::flash('importResult', $result);
        Inertia::flash('toast', [
            'type' => $result['failed'] > 0 && $result['created'] + $result['updated'] + $result['unchanged'] === 0 ? 'error' : 'success',
            'message' => $this->importMessage($result),
        ]);

        return to_route('assets.index');
    }

    /**
     * @param  array{created: int, updated: int, unchanged: int, failed: int, errors: list<string>, warnings: list<string>}  $result
     */
    private function importMessage(array $result): string
    {
        return sprintf(
            'Importación terminada: %d creados, %d actualizados, %d con error.',
            $result['created'],
            $result['updated'],
            $result['failed'],
        );
    }

    private function temporaryPath(string $prefix): string
    {
        $path = tempnam(sys_get_temp_dir(), $prefix);

        if ($path === false) {
            abort(500, 'No se pudo preparar el archivo Excel.');
        }

        return $path;
    }
}
