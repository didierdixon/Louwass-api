<?php
// app/Http/Requests/Auth/ChangePasswordRequest.php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ancien_password'  => ['required', 'string'],
            'nouveau_password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'ancien_password.required'   => 'L\'ancien mot de passe est obligatoire',
            'nouveau_password.required'  => 'Le nouveau mot de passe est obligatoire',
            'nouveau_password.min'       => 'Le nouveau mot de passe doit faire au moins 8 caractères',
            'nouveau_password.confirmed' => 'Les nouveaux mots de passe ne correspondent pas',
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