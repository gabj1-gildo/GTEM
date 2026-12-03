<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class UploadSignedTermRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'termo_assinado' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'matricula_id' => ['nullable', 'integer', 'exists:matriculas_transporte,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'termo_assinado.required' => 'Selecione o arquivo do termo assinado (PDF ou imagem digitalizada).',
            'termo_assinado.file' => 'O documento enviado é inválido.',
            'termo_assinado.mimes' => 'O termo assinado deve estar no formato PDF, JPG, PNG ou WEBP.',
            'termo_assinado.max' => 'O arquivo não pode ultrapassar 10 MB.',
        ];
    }
}

