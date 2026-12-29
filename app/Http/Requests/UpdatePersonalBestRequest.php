<?php

namespace App\Http\Requests;

use App\Support\ChronoTime;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePersonalBestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'time' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (!is_string($value) || !ChronoTime::isValid($value)) {
                        $fail('El tiempo debe seguir el formato MM:SS.mm.');
                    }
                },
            ],
            'recorded_at' => [
                'nullable',
                'date_format:Y-m-d',
                'after:1950-01-01',
                'before_or_equal:'.now(config('app.local_timezone'))->toDateString(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'recorded_at.date_format' => 'La fecha no es válida.',
            'recorded_at.after' => 'La fecha no es válida.',
            'recorded_at.before_or_equal' => 'La fecha no puede ser futura.',
        ];
    }
}

