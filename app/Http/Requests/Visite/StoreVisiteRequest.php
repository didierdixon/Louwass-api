<?php
// app/Http/Requests/Visite/StoreVisiteRequest.php

namespace App\Http\Requests\Visite;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreVisiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'annonce_id'      => ['required', 'exists:annonces,id'],
            'date_souhaitee'  => ['required', 'date', 'after:today'],
            'heure_souhaitee' => ['required', 'date_format:H:i'],
            'message'         => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'annonce_id.required'      => 'L\'annonce est obligatoire',
            'annonce_id.exists'        => 'Cette annonce n\'existe pas',
            'date_souhaitee.required'  => 'La date de visite est obligatoire',
            'date_souhaitee.after'     => 'La date doit être dans le futur',
            'heure_souhaitee.required' => 'L\'heure de visite est obligatoire',
            'heure_souhaitee.date_format' => 'Format heure invalide (HH:MM)',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Données invalides',
                'errors'  => $validator->errors(),
            ], 422)
        );
    }
}