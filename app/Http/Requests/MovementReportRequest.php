<?php

namespace App\Http\Requests;

use App\Enums\AssetMovementType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class MovementReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Blank dates default to the month of the final date, which itself defaults to today.
     */
    protected function prepareForValidation(): void
    {
        $dateTo = $this->input('date_to') ?? now(config('app.display_timezone'))->toDateString();
        $dateFrom = $this->input('date_from');

        if ($dateFrom === null && is_string($dateTo) && Carbon::canBeCreatedFromFormat($dateTo, 'Y-m-d')) {
            $dateFrom = Carbon::parse($dateTo)->startOfMonth()->toDateString();
        }

        $this->merge(['date_from' => $dateFrom, 'date_to' => $dateTo]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'type' => ['nullable', Rule::enum(AssetMovementType::class)],
            'branch_id' => ['nullable', 'integer'],
            'responsible_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_to.after_or_equal' => 'La fecha final no puede ser anterior a la inicial.',
        ];
    }
}
