<?php

namespace App\Http\Requests\AdminRematricula;

use Illuminate\Foundation\Http\FormRequest;

class RejectRematriculaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'motivo_recusa' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo_recusa.required' => 'É obrigatório informar a justificativa legal ou administrativa da recusa.',
            'motivo_recusa.min' => 'A justificativa deve conter pelo menos 5 caracteres.',
        ];
    }
}
