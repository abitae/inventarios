<?php

namespace App\Services;

use App\Concerns\AssetValidationRules;
use App\Enums\AssetStatus;
use App\Enums\Permission;
use App\Models\Area;
use App\Models\Asset;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Responsible;
use App\Models\User;
use App\Support\XlsxWorkbook;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AssetSpreadsheetService
{
    use AssetValidationRules;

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
        'categoria',
        'costo',
        'proveedor',
        'factura',
        'garantia_hasta',
    ];

    /** @var Collection<int, Branch> */
    private Collection $branches;

    /** @var Collection<int, Area> */
    private Collection $areas;

    /** @var Collection<int, Responsible> */
    private Collection $responsibles;

    /** @var Collection<int, Category> */
    private Collection $categories;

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

        Asset::query()
            ->filter($filters)
            ->with(['branch:id,name,code', 'area:id,name,code', 'responsible:id,name,email', 'category:id,code'])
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
                    $asset->category?->code,
                    $asset->purchase_cost,
                    $asset->supplier,
                    $asset->invoice_number,
                    $asset->warranty_expires_at?->toDateString(),
                ];
            });

        $this->workbook->write($path, self::HEADERS, $rows);
    }

    /**
     * The template only creates assets, so it has no code column: codes are generated on import.
     */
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

        $headers = array_values(array_diff(self::HEADERS, ['codigo']));

        $this->workbook->write($path, $headers, [[
            'Laptop de ejemplo',
            'Equipo portátil',
            'SN-0001',
            'Dell',
            'Latitude',
            AssetStatus::Disponible->label(),
            $branchCode,
            $areaCode,
            '',
            now(config('app.display_timezone'))->toDateString(),
            '',
            '',
            '1500.00',
            '',
            '',
            '',
        ]]);
    }

    /**
     * @return array{created: int, updated: int, unchanged: int, failed: int, errors: list<string>, warnings: list<string>}
     */
    public function import(string $path, User $user): array
    {
        $rows = $this->workbook->readNumbered($path);

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'El archivo Excel está vacío.',
            ]);
        }

        $headerLine = array_key_first($rows);
        $headerMap = $this->headerMap($rows[$headerLine]);
        unset($rows[$headerLine]);

        if (count($rows) > self::MAX_IMPORT_ROWS) {
            throw ValidationException::withMessages([
                'file' => 'El archivo supera el máximo de '.self::MAX_IMPORT_ROWS.' filas.',
            ]);
        }

        $this->loadCatalogs();

        $result = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'failed' => 0, 'errors' => [], 'warnings' => []];
        $seenCodes = [];

        foreach ($rows as $line => $row) {
            $payload = $this->rowPayload($headerMap, $row);

            try {
                $code = Str::upper($payload['codigo']);

                if ($code !== '' && isset($seenCodes[$code])) {
                    throw ValidationException::withMessages([
                        'codigo' => 'El código está repetido en el archivo.',
                    ]);
                }

                $seenCodes[$code] = true;

                [$outcome, $asset] = DB::transaction(fn (): array => $this->importRow($code, $payload, $user));
                $result[$outcome]++;

                $duplicate = $outcome === 'unchanged' ? null : $this->movements->serialNumberWarning($asset);

                if ($duplicate !== null) {
                    $result['warnings'][] = 'Fila '.$line.': '.$duplicate;
                }
            } catch (ValidationException $exception) {
                $result['failed']++;
                $result['errors'][] = 'Fila '.$line.': '.$this->firstError($exception);
            }
        }

        return $result;
    }

    /**
     * @param  array<string, string>  $payload
     * @return array{'created'|'updated'|'unchanged', Asset}
     */
    private function importRow(string $code, array $payload, User $user): array
    {
        if ($code === '') {
            return ['created', $this->movements->create($this->createData($payload), $user)];
        }

        $asset = Asset::query()->lockForUpdate()->where('code', $code)->first();

        if ($asset === null) {
            throw ValidationException::withMessages([
                'codigo' => 'No existe un activo con ese código. Deja el código vacío para crear uno nuevo.',
            ]);
        }

        return [$this->updateExisting($asset, $payload, $user) ? 'updated' : 'unchanged', $asset];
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
            'categoria' => ['categoria', 'category', 'codigo_categoria'],
            'costo' => ['costo', 'costo_compra', 'purchase_cost'],
            'proveedor' => ['proveedor', 'supplier'],
            'factura' => ['factura', 'numero_factura', 'invoice_number'],
            'garantia_hasta' => ['garantia_hasta', 'garantia', 'warranty_expires_at'],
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
        if ($payload['sucursal'] === '' || $payload['area'] === '') {
            throw ValidationException::withMessages([
                'sucursal' => 'La sucursal y el área son obligatorias.',
            ]);
        }

        $branch = $this->findBranch($payload['sucursal']);

        return [
            ...$this->validatedDetails($this->details($payload)),
            'category_id' => $payload['categoria'] === '' ? null : $this->findCategory($payload['categoria'])->id,
            'status' => $payload['estado'] === '' ? AssetStatus::Disponible : $this->statusFrom($payload['estado']),
            'branch_id' => $branch->id,
            'area_id' => $this->findArea($payload['area'], $branch)->id,
            'responsible_id' => $payload['responsable'] === '' ? null : $this->findResponsible($payload['responsable'])->id,
        ];
    }

    /**
     * Apply only what differs from the stored asset. Empty cells keep the current value.
     *
     * @param  array<string, string>  $payload
     */
    private function updateExisting(Asset $asset, array $payload, User $user): bool
    {
        $changed = $this->updateDetails($asset, $payload);

        $branch = $payload['sucursal'] === ''
            ? $this->branches->findOrFail($asset->branch_id)
            : $this->findBranch($payload['sucursal'], $asset->branch_id);
        $areaValue = $payload['area'] === ''
            ? $this->areas->findOrFail($asset->area_id)->code
            : $payload['area'];
        $areaId = $this->findArea($areaValue, $branch, $asset->area_id)->id;
        $responsibleId = $payload['responsable'] === ''
            ? $asset->responsible_id
            : $this->findResponsible($payload['responsable'], $asset->responsible_id)->id;
        $status = $payload['estado'] === '' ? $asset->status : $this->statusFrom($payload['estado']);

        $responsibleChanged = $responsibleId !== $asset->responsible_id;
        $statusChanged = $status !== $asset->status;
        $moved = $branch->id !== $asset->branch_id || $areaId !== $asset->area_id || $responsibleChanged;

        if (! $moved && ! $statusChanged) {
            return $changed;
        }

        if ($asset->isRetired()) {
            throw ValidationException::withMessages([
                'estado' => 'Un activo dado de baja no admite traslados ni cambios de estado.',
            ]);
        }

        if ($statusChanged && $status === AssetStatus::Disponible && $responsibleChanged) {
            throw ValidationException::withMessages([
                'estado' => 'Un activo disponible no puede tener responsable.',
            ]);
        }

        if ($statusChanged && $status === AssetStatus::DadoDeBaja && ! $user->hasPermission(Permission::RetireAssets)) {
            throw ValidationException::withMessages([
                'estado' => 'No tienes permiso para dar de baja activos.',
            ]);
        }

        if ($moved) {
            $asset = $this->movements->transfer($asset, [
                'branch_id' => $branch->id,
                'area_id' => $areaId,
                'responsible_id' => $responsibleId,
                'notes' => 'Actualizado desde Excel.',
            ], $user);
        }

        if ($statusChanged && $status !== $asset->status) {
            $this->movements->changeStatus($asset, $status, $asset->responsible_id, 'Actualizado desde Excel.', $user);
        }

        return true;
    }

    /**
     * @param  array<string, string>  $payload
     */
    private function updateDetails(Asset $asset, array $payload): bool
    {
        $provided = array_filter($this->details($payload), fn (?string $value): bool => $value !== null);
        $details = $this->validatedDetails(['name' => $asset->name, ...$provided]);

        if ($payload['categoria'] !== '') {
            $details['category_id'] = $this->findCategory($payload['categoria'], $asset->category_id)->id;
        }

        if (! $asset->fill($details)->isDirty()) {
            return false;
        }

        return $asset->save();
    }

    /**
     * @param  array<string, string>  $payload
     * @return array<string, string|null>
     */
    private function details(array $payload): array
    {
        return [
            'name' => $this->nullable($payload['nombre']),
            'description' => $this->nullable($payload['descripcion']),
            'serial_number' => $this->nullable($payload['numero_serie']),
            'brand' => $this->nullable($payload['marca']),
            'model' => $this->nullable($payload['modelo']),
            'acquired_at' => $this->dateFrom($payload['fecha_adquisicion'], 'fecha de adquisición'),
            'purchase_cost' => $this->costFrom($payload['costo']),
            'supplier' => $this->nullable($payload['proveedor']),
            'invoice_number' => $this->nullable($payload['factura']),
            'warranty_expires_at' => $this->dateFrom($payload['garantia_hasta'], 'fecha de garantía'),
            'notes' => $this->nullable($payload['notas']),
        ];
    }

    /**
     * @param  array<string, string|null>  $details
     * @return array<string, mixed>
     */
    private function validatedDetails(array $details): array
    {
        return Validator::make($details, array_intersect_key($this->assetDetailRules(), $details))->validate();
    }

    private function loadCatalogs(): void
    {
        $this->branches = Branch::query()->get();
        $this->areas = Area::query()->get();
        $this->responsibles = Responsible::query()->get();
        $this->categories = Category::query()->get();
    }

    private function findBranch(string $value, ?int $currentId = null): Branch
    {
        return $this->findInCatalog(
            $this->branches,
            $value,
            ['code', 'name'],
            $currentId,
            'No se encontró una sucursal activa con ese código o nombre.',
            'Hay más de una sucursal con ese nombre. Usa el código.',
        );
    }

    private function findArea(string $value, Branch $branch, ?int $currentId = null): Area
    {
        return $this->findInCatalog(
            $this->areas->where('branch_id', $branch->id),
            $value,
            ['code', 'name'],
            $currentId,
            'No se encontró un área activa de esa sucursal con ese código o nombre.',
            'Hay más de un área con ese nombre. Usa el código.',
        );
    }

    private function findResponsible(string $value, ?int $currentId = null): Responsible
    {
        return $this->findInCatalog(
            $this->responsibles,
            $value,
            ['email', 'name'],
            $currentId,
            'No se encontró un responsable activo con ese nombre o correo.',
            'Hay más de un responsable con ese nombre. Usa el correo.',
        );
    }

    private function findCategory(string $value, ?int $currentId = null): Category
    {
        return $this->findInCatalog(
            $this->categories,
            $value,
            ['code', 'name'],
            $currentId,
            'No se encontró una categoría activa con ese código o nombre.',
            'Hay más de una categoría con ese nombre. Usa el código.',
        );
    }

    /**
     * The record already linked to the asset wins, even when it is inactive.
     *
     * @template TModel of Model
     *
     * @param  Collection<int, TModel>  $records
     * @param  list<string>  $columns
     * @return TModel
     */
    private function findInCatalog(
        Collection $records,
        string $value,
        array $columns,
        ?int $currentId,
        string $missingMessage,
        string $ambiguousMessage,
    ): Model {
        $normalized = $this->normalize($value);
        $active = [];

        foreach ($records as $record) {
            $values = array_map(fn (string $column): string => $this->normalize((string) $record->getAttribute($column)), $columns);

            if (! in_array($normalized, $values, true)) {
                continue;
            }

            if ($record->getKey() === $currentId) {
                return $record;
            }

            if ($record->getAttribute('is_active')) {
                $active[] = $record;
            }
        }

        $match = $active[0] ?? null;

        if ($match === null || count($active) > 1) {
            throw ValidationException::withMessages([
                'catalogo' => $match === null ? $missingMessage : $ambiguousMessage,
            ]);
        }

        return $match;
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

    /**
     * Accept Excel serial dates, YYYY-MM-DD and DD/MM/YYYY.
     */
    private function dateFrom(string $value, string $label): ?string
    {
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{5}(\.\d+)?$/', $value) === 1) {
            return Carbon::create(1899, 12, 30)?->addDays((int) $value)->toDateString();
        }

        if (preg_match('/^(?<year>\d{4})-(?<month>\d{2})-(?<day>\d{2})([T ][\d:.]+Z?)?$/', $value, $parts) !== 1
            && preg_match('#^(?<day>\d{1,2})[/-](?<month>\d{1,2})[/-](?<year>\d{4})$#', $value, $parts) !== 1) {
            throw $this->invalidDate($label);
        }

        [$year, $month, $day] = [(int) $parts['year'], (int) $parts['month'], (int) $parts['day']];

        if (! checkdate($month, $day, $year)) {
            throw $this->invalidDate($label);
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    private function invalidDate(string $label): ValidationException
    {
        return ValidationException::withMessages([
            'fecha' => 'La '.$label.' no es válida. Usa DD/MM/AAAA.',
        ]);
    }

    /**
     * Accept 1234.5, 1,234.50, 1234,50 and an optional "S/" prefix.
     */
    private function costFrom(string $value): ?string
    {
        $value = Str::of($value)->replaceMatches('#^S/\.?#i', '')->replaceMatches('/\s/', '')->toString();

        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $value) === 1) {
            $value = str_replace(',', '', $value);
        } elseif (preg_match('/^\d+,\d{1,2}$/', $value) === 1) {
            $value = str_replace(',', '.', $value);
        }

        return is_numeric($value) ? number_format((float) $value, 2, '.', '') : $value;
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
