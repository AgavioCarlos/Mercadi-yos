<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

class StoreCommunitySubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string|In>> */
    public function rules(): array
    {
        return [
            'categoria' => ['required', Rule::in(['aviso', 'evento', 'actividad'])],
            'titulo' => ['required', 'string', 'max:180'],
            'contenido' => ['required', 'string', 'max:5000'],
            'ubicacion' => ['nullable', 'string', 'max:255'],
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'contacto_nombre' => ['nullable', 'string', 'max:120'],
            'contacto_correo' => ['nullable', 'email', 'max:190'],
            'contacto_telefono' => ['nullable', 'string', 'max:30'],
            'consentimiento' => ['accepted'],
        ];
    }
}
