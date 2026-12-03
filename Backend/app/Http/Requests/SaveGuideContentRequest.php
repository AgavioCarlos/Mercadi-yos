<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

class SaveGuideContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string|In>> */
    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::in([
                'evento',
                'oferta',
                'lugar',
                'ruta',
                'actividad',
                'hospedaje',
                'transporte',
                'fiesta',
                'historia',
                'personaje',
                'gastronomia',
                'tablon',
            ])],
            'titulo' => ['required', 'string', 'max:180'],
            'resumen' => ['nullable', 'string', 'max:320'],
            'contenido' => ['nullable', 'string', 'max:10000'],
            'imagen_url' => ['nullable', 'url', 'max:2048'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'latitud' => ['nullable', 'numeric', 'between:-90,90'],
            'longitud' => ['nullable', 'numeric', 'between:-180,180'],
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'vence_en' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'fuente' => ['nullable', 'string', 'max:255'],
            'fuente_url' => ['nullable', 'url', 'max:2048'],
            'publicar' => ['nullable', 'boolean'],
            'verificar' => ['nullable', 'boolean'],
        ];
    }
}
