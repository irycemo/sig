<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class FeatureRequest extends FormRequest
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
            'nombre' => ['required', 'string', 'max:255'],
            'geometry' => ['required', 'string'],
            'atributos' => ['nullable', 'array'],
            'atributos.*' => ['nullable', function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && mb_strlen($value) > 2000) {
                    $fail('El atributo «'.$attribute.'» es demasiado largo (máximo 2000 caracteres).');

                    return;
                }

                if (is_scalar($value)) {
                    return;
                }

                $fail('Los atributos solo pueden ser texto, número o booleano.');
            }],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $geometry = $this->input('geometry');

            if (! is_string($geometry)) {
                return;
            }

            $decoded = json_decode($geometry, true);

            if (! is_array($decoded) || ! isset($decoded['type'], $decoded['coordinates'])) {
                $validator->errors()->add('geometry', 'La geometry debe ser GeoJSON válido (type y coordinates).');
            }
        });
    }
}
