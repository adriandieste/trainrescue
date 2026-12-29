<?php

namespace App\Http\Requests;

use App\Support\ChronoTime;
use Illuminate\Foundation\Http\FormRequest;

class CompletarWorkoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'effort' => ['nullable', 'integer', 'between:1,10'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'times' => ['nullable', 'array', 'max:100'],
            'times.*.position' => ['required', 'integer', 'min:0'],
            'times.*.values' => ['present', 'array', 'max:100'],
            'times.*.values.*' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! is_string($value) || ! ChronoTime::isValid($value)) {
                        $fail('Los tiempos deben seguir el formato MM:SS.mm.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'effort.between' => 'El esfuerzo debe estar entre 1 y 10.',
            'comment.max' => 'El comentario no puede superar los 1000 caracteres.',
        ];
    }
}
