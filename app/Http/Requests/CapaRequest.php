<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CapaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->es_admin ?? false;
    }

    /**
     * @return array<string, array<int, string|int|array<int, string>>>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'tipo' => ['required', Rule::in(['punto', 'linea', 'poligono'])],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'fuente' => ['nullable', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'orden' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'visible_por_defecto' => ['nullable', 'boolean'],
        ];
    }
}
