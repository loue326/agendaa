<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreEventRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'date' => ['required', 'date'],
            'heure' => ['nullable', 'date_format:H:i'],
            'lieu' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ];
    }

    /**
     * Messages de validation affichés à l'utilisateur.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'titre.required' => 'Le titre est obligatoire.',
            'titre.string' => 'Le titre doit être un texte.',
            'titre.max' => 'Le titre ne peut pas dépasser 255 caractères.',
            'description.string' => 'La description doit être un texte.',
            'description.max' => 'La description ne peut pas dépasser 5000 caractères.',
            'date.required' => 'La date est obligatoire.',
            'date.date' => 'La date doit être une date valide.',
            'heure.date_format' => 'L’heure doit être au format HH:MM.',
            'lieu.required' => 'Le lieu est obligatoire.',
            'lieu.string' => 'Le lieu doit être un texte.',
            'lieu.max' => 'Le lieu ne peut pas dépasser 255 caractères.',
            'category_id.integer' => 'La catégorie sélectionnée est invalide.',
            'category_id.exists' => 'La catégorie sélectionnée n’existe pas.',
        ];
    }
}
