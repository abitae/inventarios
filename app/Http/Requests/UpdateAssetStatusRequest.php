<?php

namespace App\Http\Requests;

use App\Enums\AssetStatus;
use App\Enums\Permission;
use App\Models\Asset;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAssetStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        return $this->input('status') !== AssetStatus::DadoDeBaja->value
            || $user->hasPermission(Permission::RetireAssets);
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
            'status' => ['required', Rule::enum(AssetStatus::class)],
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
                    $validator->errors()->add('status', 'Un activo dado de baja no admite cambios de estado.');
                }

                if ($this->input('status') === AssetStatus::Asignado->value
                    && ! $this->filled('responsible_id')
                    && $asset->responsible_id === null) {
                    $validator->errors()->add('responsible_id', 'Un activo asignado requiere un responsable.');
                }
            },
        ];
    }
}
