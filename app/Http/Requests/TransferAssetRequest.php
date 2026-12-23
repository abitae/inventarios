<?php

namespace App\Http\Requests;

use App\Models\Area;
use App\Models\Asset;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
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
        /** @var Asset $asset */
        $asset = $this->route('asset');

        return [
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where(
                fn (Builder $query) => $query->where('is_active', true)->orWhere('id', $asset->branch_id),
            )],
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')->where(
                fn (Builder $query) => $query->where('is_active', true)->orWhere('id', $asset->area_id),
            )],
            'responsible_id' => ['nullable', 'integer', Rule::exists('responsibles', 'id')->where(
                fn (Builder $query) => $query->where('is_active', true)->orWhere('id', $asset->responsible_id),
            )],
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
            },
        ];
    }
}
