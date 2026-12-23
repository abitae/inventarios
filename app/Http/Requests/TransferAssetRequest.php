<?php

namespace App\Http\Requests;

use App\Enums\AssetStatus;
use App\Models\Area;
use App\Models\Asset;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TransferAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'responsible_id' => $this->filled('responsible_id') ? $this->input('responsible_id') : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')->where('is_active', true)],
            'responsible_id' => ['nullable', 'integer', Rule::exists('responsibles', 'id')->where('is_active', true)],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Asset $asset */
                $asset = $this->route('asset');

                if ($asset->isRetired()) {
                    $validator->errors()->add('asset', 'Un activo dado de baja no admite traslados ni reasignaciones.');
                }

                if ($validator->errors()->hasAny(['branch_id', 'area_id'])) {
                    return;
                }

                $area = Area::query()->find($this->integer('area_id'));

                if ($area !== null && $area->branch_id !== $this->integer('branch_id')) {
                    $validator->errors()->add('area_id', 'El área debe pertenecer a la sucursal seleccionada.');
                }

                if ($asset->status === AssetStatus::Asignado && ! $this->filled('responsible_id')) {
                    $validator->errors()->add('responsible_id', 'Un activo asignado requiere un responsable.');
                }
            },
        ];
    }
}
