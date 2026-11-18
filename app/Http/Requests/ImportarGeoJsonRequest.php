<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportarGeoJsonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->es_admin ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'archivo' => ['nullable', 'file', 'mimes:geojson,json,txt', 'max:25600'],
            'geojson' => ['nullable', 'string'],
        ];
    }
}
