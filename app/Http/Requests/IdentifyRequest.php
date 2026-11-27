<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IdentifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string|int>>
     */
    public function rules(): array
    {
        return [
            'lon' => ['required', 'numeric', 'between:-180,180'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'zoom' => ['nullable', 'integer', 'between:0,22'],
            'layers' => ['sometimes', 'array'],
            'layers.*' => ['string', 'distinct'],
        ];
    }
}
