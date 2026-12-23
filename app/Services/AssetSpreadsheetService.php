<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Models\Area;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\Responsible;
use App\Models\User;
use App\Support\XlsxWorkbook;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AssetSpreadsheetService
{
    public const MAX_IMPORT_ROWS = 2000;

    /**
     * @var list<string>
     */
    public const HEADERS = [
        'codigo',
        'nombre',
        'descripcion',
        'numero_serie',
        'marca',
        'modelo',
        'estado',
        'sucursal',
        'area',
        'responsable',
        'fecha_adquisicion',
        'notas',
    ];

    public function __construct(
        private XlsxWorkbook $workbook,
        private AssetMovementService $movements,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function export(array $filters, string $path): void
    {
        $rows = [];

        $this->filteredQuery($filters)
            ->with(['branch:id,name,code', 'area:id,name,code', 'responsible:id,name,email'])
            ->orderBy('code')
            ->lazy()
            ->each(function (Asset $asset) use (&$rows): void {
                $rows[] = [
                    $asset->code,
                    $asset->name,
                    $asset->description,
                    $asset->serial_number,
                    $asset->brand,
                    $asset->model,
                    $asset->status->label(),
                    $asset->branch?->code,
                    $asset->area?->code,
                    $asset->responsible?->email ?: $asset->responsible?->name,
                    $asset->acquired_at?->toDateString(),
                    $asset->notes,
                ];
            });

        $this->workbook->write($path, self::HEADERS, $rows);
    }

    public function template(string $path): void
    {
        $branch = Branch::query()->active()->orderBy('name')->first();
        $area = $branch === null
            ? null
            : Area::query()->active()->where('branch_id', $branch->id)->orderBy('name')->first();
        $branchCode = 'LIM';
        $areaCode = 'SIS';

        if ($branch !== null) {
            $branchCode = $branch->code;
        }

        if ($area !== null) {
            $areaCode = $area->code;
        }

        $this->workbook->write($path, self::HEADERS, [[
            '',
            'Laptop de ejemplo',
            'Equipo portátil',
            'SN-0001',
            'Dell',
            'Latitude',
            AssetStatus::Disponible->label(),
            $branchCode,
            $areaCode,
            '',
            now()->toDateString(),
            '',
        ]]);
    }

    /**
     * @return array{created: int, updated: int, failed: int, errors: list<string>}
     */
    public function import(string $path, User $user): array
    {
        $rows = $this->workbook->read($path);

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'El archivo Excel está vacío.',
            ]);
        }

        $headerMap = $this->headerMap($rows[0]);
        $dataRows = array_slice($rows, 1);

        if (count($dataRows) > self::MAX_IMPORT_ROWS) {
            throw ValidationException::withMessages([
                'file' => 'El archivo supera el máximo de '.self::MAX_IMPORT_ROWS.' filas.',
            ]);
        }

        $created = 0;
        $updated = 0;
        $errors = [];
        $seenCodes = [];

        foreach ($dataRows as $index => $row) {
            $line = $index + 2;
            $payload = $this->rowPayload($headerMap, $row);

            try {
                $code = $payload['codigo'];

                if ($code !== '') {
                    $normalizedCode = Str::upper($code);

                    if (isset($seenCodes[$normalizedCode])) {
                        throw ValidationException::withMessages([
                            'codigo' => 'El código está repetido en el archivo.',
                        ]);
                    }

                    $seenCodes[$normalizedCode] = true;
                }

                $asset = $code === ''
                    ? null
                    : Asset::query()->where('code', $code)->first();

                if ($code !== '' && $asset === null) {
                    throw ValidationException::withMessages([
                        'codigo' => 'No existe un activo con ese código. Deja el código vacío para crear uno nuevo.',
                    ]);
                }

                if ($asset === null) {
                    $this->movements->create($this->createData($payload), $user);
                    $created++;

                    continue;
                }

                $this->updateExisting($asset, $payload, $user);
                $updated++;
            } catch (ValidationException $exception) {
                $errors[] = 'Fila '.$line.': '.$this->firstError($exception);
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'failed' => count($errors),
            'errors' => $errors,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Asset>
     */
    public function filteredQuery(array $filters): Builder
    {
        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';

        return Asset::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('code', 'like', '%'.$search.'%')
                        ->orWhere('name', 'like', '%'.$search.'%');
                });
            })
            ->when(filled($filters['branch_id'] ?? null), fn (Builder $query) => $query->where('branch_id', (int) $filters['branch_id']))
            ->when(filled($filters['area_id'] ?? null), fn (Builder $query) => $query->where('area_id', (int) $filters['area_id']))
            ->when(filled($filters['responsible_id'] ?? null), fn (Builder $query) => $query->where('responsible_id', (int) $filters['responsible_id']))
            ->when(filled($filters['status'] ?? null), fn (Builder $query) => $query->where('status', (string) $filters['status']));
    }

    /**
     * @param  list<string>  $headers
     * @return array<string, int>
     */
    private function headerMap(array $headers): array
    {
        $aliases = [
            'codigo' => ['codigo', 'code'],
            'nombre' => ['nombre', 'name'],
            'descripcion' => ['descripcion', 'description'],
            'numero_serie' => ['numero_serie', 'numero_de_serie', 'serial', 'serial_number', 'n_serie'],
            'marca' => ['marca', 'brand'],
            'modelo' => ['modelo', 'model'],
            'estado' => ['estado', 'status'],
            'sucursal' => ['sucursal', 'branch', 'codigo_sucursal'],
            'area' => ['area', 'codigo_area'],
            'responsable' => ['responsable', 'responsible'],
            'fecha_adquisicion' => ['fecha_adquisicion', 'acquired_at', 'fecha'],
            'notas' => ['notas', 'notes'],
        ];

        $normalizedHeaders = [];

        foreach ($headers as $index => $header) {
            $normalizedHeaders[$this->normalize($header)] = $index;
        }

        $map = [];

        foreach ($aliases as $field => $names) {
            foreach ($names as $name) {
                if (array_key_exists($name, $normalizedHeaders)) {
                    $map[$field] = $normalizedHeaders[$name];

                    break;
                }
            }
        }

        foreach (['nombre', 'sucursal', 'area'] as $required) {
            if (! array_key_exists($required, $map)) {
                throw ValidationException::withMessages([
                    'file' => 'Falta la columna '.$required.' en el archivo Excel.',
                ]);
            }
        }

        return $map;
    }

    /**
     * @param  array<string, int>  $headerMap
     * @param  list<string>  $row
     * @return array<string, string>
     */
    private function rowPayload(array $headerMap, array $row): array
    {
        $payload = [];

        foreach (self::HEADERS as $header) {
            $index = $headerMap[$header] ?? null;
            $payload[$header] = $index === null ? '' : trim((string) ($row[$index] ?? ''));
        }

        return $payload;
    }

    /**
     * @param  array<string, string>  $payload
     * @return array<string, mixed>
     */
    private function createData(array $payload): array
    {
        $data = $this->validatedCatalogData($payload, true);
        $status = $this->statusFrom($payload['estado'] !== '' ? $payload['estado'] : AssetStatus::Disponible->value);

        if ($status === AssetStatus::Asignado && $data['responsible_id'] === null) {
            throw ValidationException::withMessages([
                'responsable' => 'Un activo asignado requiere un responsable.',
            ]);
        }

        return [
            ...$data,
            'status' => $status->value,
            'name' => $this->requiredName($payload['nombre']),
            'description' => $this->nullable($payload['descripcion']),
            'serial_number' => $this->nullable($payload['numero_serie']),
            'brand' => $this->nullable($payload['marca']),
            'model' => $this->nullable($payload['modelo']),
            'acquired_at' => $this->dateFrom($payload['fecha_adquisicion']),
            'notes' => $this->nullable($payload['notas']),
        ];
    }

    /**
     * @param  array<string, string>  $payload
     */
    private function updateExisting(Asset $asset, array $payload, User $user): void
    {
        $details = [
            'name' => $payload['nombre'] !== '' ? $this->requiredName($payload['nombre']) : $asset->name,
            'description' => $payload['descripcion'] !== '' ? $payload['descripcion'] : $asset->description,
            'serial_number' => $payload['numero_serie'] !== '' ? $payload['numero_serie'] : $asset->serial_number,
            'brand' => $payload['marca'] !== '' ? $payload['marca'] : $asset->brand,
            'model' => $payload['modelo'] !== '' ? $payload['modelo'] : $asset->model,
            'acquired_at' => $payload['fecha_adquisicion'] !== '' ? $this->dateFrom($payload['fecha_adquisicion']) : $asset->acquired_at?->toDateString(),
            'notes' => $payload['notas'] !== '' ? $payload['notas'] : $asset->notes,
        ];

        $this->movements->updateDetails($asset, $details);
        $asset->refresh();

        $locationProvided = $payload['sucursal'] !== '' || $payload['area'] !== '' || $payload['responsable'] !== '';
        $statusProvided = $payload['estado'] !== '';

        if (! $locationProvided && ! $statusProvided) {
            return;
        }

        if ($asset->isRetired()) {
            throw ValidationException::withMessages([
                'estado' => 'Un activo dado de baja no admite traslados ni cambios de estado.',
            ]);
        }

        if ($locationProvided) {
            $catalog = $this->validatedCatalogData([
                'sucursal' => $payload['sucursal'] !== '' ? $payload['sucursal'] : ($asset->branch()->value('code') ?? ''),
                'area' => $payload['area'] !== '' ? $payload['area'] : ($asset->area()->value('code') ?? ''),
                'responsable' => $payload['responsable'] !== '' ? $payload['responsable'] : (string) ($asset->responsible()->value('email') ?: $asset->responsible()->value('name') ?: ''),
            ], false);

            $responsibleId = $payload['responsable'] !== ''
                ? $catalog['responsible_id']
                : $asset->responsible_id;

            if (
                $catalog['branch_id'] !== $asset->branch_id
                || $catalog['area_id'] !== $asset->area_id
                || $responsibleId !== $asset->responsible_id
            ) {
                $this->movements->transfer($asset, [
                    'branch_id' => $catalog['branch_id'],
                    'area_id' => $catalog['area_id'],
                    'responsible_id' => $responsibleId,
                    'notes' => 'Actualizado desde Excel.',
                ], $user);
                $asset->refresh();
            }
        }

        if ($statusProvided) {
            $status = $this->statusFrom($payload['estado']);

            if ($status !== $asset->status) {
                $this->movements->changeStatus(
                    $asset,
                    $status,
                    $asset->responsible_id,
                    'Actualizado desde Excel.',
                    $user,
                );
            }
        }
    }

    /**
     * @param  array<string, string>  $payload
     * @return array{branch_id: int, area_id: int, responsible_id: int|null}
     */
    private function validatedCatalogData(array $payload, bool $requireLocation): array
    {
        if ($requireLocation && ($payload['sucursal'] === '' || $payload['area'] === '')) {
            throw ValidationException::withMessages([
                'sucursal' => 'La sucursal y el área son obligatorias.',
            ]);
        }

        $branch = $this->findBranch($payload['sucursal']);
        $area = $this->findArea($payload['area'], $branch);
        $responsible = $payload['responsable'] === '' ? null : $this->findResponsible($payload['responsable']);

        return [
            'branch_id' => $branch->id,
            'area_id' => $area->id,
            'responsible_id' => $responsible?->id,
        ];
    }

    private function findBranch(string $value): Branch
    {
        $normalized = $this->normalize($value);

        $matches = Branch::query()
            ->active()
            ->get()
            ->filter(fn (Branch $branch) => $this->normalize($branch->code) === $normalized || $this->normalize($branch->name) === $normalized)
            ->values();

        if ($matches->count() === 1) {
            return $matches->first();
        }

        throw ValidationException::withMessages([
            'sucursal' => $matches->isEmpty()
                ? 'No se encontró una sucursal activa con ese código o nombre.'
                : 'Hay más de una sucursal con ese nombre. Usa el código.',
        ]);
    }

    private function findArea(string $value, Branch $branch): Area
    {
        $normalized = $this->normalize($value);

        $matches = Area::query()
            ->active()
            ->where('branch_id', $branch->id)
            ->get()
            ->filter(fn (Area $area) => $this->normalize($area->code) === $normalized || $this->normalize($area->name) === $normalized)
            ->values();

        if ($matches->count() === 1) {
            return $matches->first();
        }

        throw ValidationException::withMessages([
            'area' => $matches->isEmpty()
                ? 'No se encontró un área activa de esa sucursal con ese código o nombre.'
                : 'Hay más de un área con ese nombre. Usa el código.',
        ]);
    }

    private function findResponsible(string $value): Responsible
    {
        $normalized = $this->normalize($value);

        $matches = Responsible::query()
            ->active()
            ->get()
            ->filter(function (Responsible $responsible) use ($normalized): bool {
                return $this->normalize((string) $responsible->email) === $normalized
                    || $this->normalize($responsible->name) === $normalized;
            })
            ->values();

        if ($matches->count() === 1) {
            return $matches->first();
        }

        throw ValidationException::withMessages([
            'responsable' => $matches->isEmpty()
                ? 'No se encontró un responsable activo con ese nombre o correo.'
                : 'Hay más de un responsable con ese nombre. Usa el correo.',
        ]);
    }

    private function statusFrom(string $value): AssetStatus
    {
        $normalized = $this->normalize($value);

        foreach (AssetStatus::cases() as $status) {
            if ($this->normalize($status->value) === $normalized || $this->normalize($status->label()) === $normalized) {
                return $status;
            }
        }

        throw ValidationException::withMessages([
            'estado' => 'El estado no es válido.',
        ]);
    }

    private function dateFrom(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        if (is_numeric($value) && (float) $value > 20000) {
            return Carbon::create(1899, 12, 30)?->addDays((int) $value)->toDateString();
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'fecha_adquisicion' => 'La fecha de adquisición no es válida.',
            ]);
        }
    }

    private function requiredName(string $name): string
    {
        if ($name === '') {
            throw ValidationException::withMessages([
                'nombre' => 'El nombre es obligatorio.',
            ]);
        }

        if (Str::length($name) > 255) {
            throw ValidationException::withMessages([
                'nombre' => 'El nombre no puede superar 255 caracteres.',
            ]);
        }

        return $name;
    }

    private function nullable(string $value): ?string
    {
        return $value === '' ? null : $value;
    }

    private function firstError(ValidationException $exception): string
    {
        $message = collect($exception->errors())->flatten()->first();

        return is_string($message) ? $message : 'No se pudo importar la fila.';
    }

    private function normalize(string $value): string
    {
        return Str::of($value)->ascii()->lower()->replace([' ', '-'], '_')->trim()->toString();
    }
}
