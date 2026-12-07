<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateEventRequest extends StoreEventRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * Les règles utilisent "sometimes" pour accepter les mises à jour
     * partielles (PATCH) tout en restant strictes sur les champs envoyés.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'titre' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'date' => ['sometimes', 'required', 'date'],
            'heure' => ['sometimes', 'nullable', 'date_format:H:i'],
            'lieu' => ['sometimes', 'required', 'string', 'max:255'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
        ];
    }
}
