<?php

namespace App\Http\Requests;

use App\Enums\AssetStatus;
use App\Models\Area;
use App\Services\AssetImageService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'responsible_id' => $this->filled('responsible_id') ? $this->input('responsible_id') : null,
            'status' => $this->input('status', AssetStatus::Disponible->value),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(AssetStatus::class)],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')->where('is_active', true)],
            'responsible_id' => ['nullable', 'integer', Rule::exists('responsibles', 'id')->where('is_active', true)],
            'acquired_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'images' => ['nullable', 'array', 'max:'.AssetImageService::MAX_IMAGES],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'images.max' => 'Cada activo admite hasta 8 imágenes.',
            'images.*.image' => 'Cada archivo debe ser una imagen.',
            'images.*.mimes' => 'Las imágenes deben ser JPG, PNG o WEBP.',
            'images.*.max' => 'Cada imagen no puede superar 4 MB.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['branch_id', 'area_id'])) {
                    return;
                }

                $area = Area::query()->find($this->integer('area_id'));

                if ($area !== null && $area->branch_id !== $this->integer('branch_id')) {
                    $validator->errors()->add('area_id', 'El área debe pertenecer a la sucursal seleccionada.');
                }

                if ($this->input('status') === AssetStatus::Asignado->value && ! $this->filled('responsible_id')) {
                    $validator->errors()->add('responsible_id', 'Un activo asignado requiere un responsable.');
                }
            },
        ];
    }
}
