<?php

namespace App\Http\Requests;

use App\Models\Responsible;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustodyDocumentRequest extends FormRequest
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
        /** @var Responsible $responsible */
        $responsible = $this->route('responsible');

        return [
            'type' => ['required', Rule::in(['entrega', 'devolucion'])],
            'assets' => ['required', 'array', 'min:1'],
            'assets.*' => ['integer', Rule::exists('assets', 'id')->where('responsible_id', $responsible->id)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'assets.required' => 'Selecciona al menos un activo.',
            'assets.*.exists' => 'Uno de los activos ya no está a cargo de este responsable.',
        ];
    }
}
