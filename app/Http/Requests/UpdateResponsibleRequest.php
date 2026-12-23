<?php

namespace App\Http\Requests;

use App\Models\Area;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateResponsibleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')],
            'area_id' => ['nullable', 'integer', Rule::exists('areas', 'id')],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->filled('area_id')) {
                    return;
                }

                $area = Area::query()->find($this->integer('area_id'));

                if ($area === null) {
                    return;
                }

                if ($this->filled('branch_id') && $area->branch_id !== $this->integer('branch_id')) {
                    $validator->errors()->add('area_id', 'El área debe pertenecer a la sucursal seleccionada.');
                }
            },
        ];
    }
}
