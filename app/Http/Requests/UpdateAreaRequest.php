<?php

namespace App\Http\Requests;

use App\Models\Area;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAreaRequest extends FormRequest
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
        /** @var Area $area */
        $area = $this->route('area');

        return [
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('areas', 'code')
                    ->where(fn ($query) => $query->where('branch_id', $this->integer('branch_id')))
                    ->ignore($area),
            ],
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
                /** @var Area $area */
                $area = $this->route('area');

                if ($area->branch_id === $this->integer('branch_id')) {
                    return;
                }

                if ($area->assets()->exists() || $area->responsibles()->exists()) {
                    $validator->errors()->add('branch_id', 'No se puede cambiar la sucursal de un área con activos o responsables.');
                }
            },
        ];
    }
}
