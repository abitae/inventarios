<?php

namespace App\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;

trait AssetValidationRules
{
    /**
     * Rules for the descriptive data of an asset, shared by forms and imports.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    protected function assetDetailRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'acquired_at' => ['nullable', 'date'],
            'purchase_cost' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'supplier' => ['nullable', 'string', 'max:255'],
            'invoice_number' => ['nullable', 'string', 'max:255'],
            'warranty_expires_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
