<?php

namespace App\Http\Requests;

use App\Concerns\AssetValidationRules;
use App\Models\Asset;
use App\Services\AssetImageService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAssetRequest extends FormRequest
{
    use AssetValidationRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Asset $asset */
        $asset = $this->route('asset');

        return [
            ...$this->assetDetailRules(),
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where(
                fn (Builder $query) => $query->where('is_active', true)->orWhere('id', $asset->category_id),
            )],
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
                $asset = $this->route('asset');

                if (! $asset instanceof Asset || $validator->errors()->has('images')) {
                    return;
                }

                $incoming = count($this->file('images', []));

                if ($asset->images()->count() + $incoming > AssetImageService::MAX_IMAGES) {
                    $validator->errors()->add('images', 'Cada activo admite hasta 8 imágenes.');
                }
            },
        ];
    }
}
