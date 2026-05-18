<?php
// app/Http/Requests/Auth/RegisterRequest.php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom'       => ['required', 'string', 'max:100'],
            'prenom'    => ['required', 'string', 'max:100'],
            'email'     => ['required', 'email', 'unique:users,email'],
            'telephone' => ['nullable', 'string', 'unique:users,telephone'],
            'password'  => ['required', 'string', 'min:8', 'confirmed'],
            'role'      => ['required', 'in:locataire,proprietaire,agence'],
            'whatsapp'  => ['nullable', 'string'],
// Champs agence (requis si role = agence)
'nom_agence'         => ['nullable', 'string', 'max:150'],
'adresse_agence'     => ['nullable', 'string', 'max:255'],
'ville_agence'       => ['nullable', 'string', 'max:100'],
'description_agence' => ['nullable', 'string', 'max:1000'],
'site_web'           => ['nullable', 'url', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required'       => 'Le nom est obligatoire',
            'prenom.required'    => 'Le prénom est obligatoire',
            'email.required'     => 'L\'email est obligatoire',
            'email.email'        => 'L\'email n\'est pas valide',
            'email.unique'       => 'Cet email est déjà utilisé',
            'telephone.unique'   => 'Ce numéro est déjà utilisé',
            'password.required'  => 'Le mot de passe est obligatoire',
            'password.min'       => 'Le mot de passe doit faire au moins 8 caractères',
            'password.confirmed' => 'Les mots de passe ne correspondent pas',
            'role.required'      => 'Le rôle est obligatoire',
            'role.in'            => 'Le rôle doit être : locataire, proprietaire ou agence',
        ];
    }

    // Retourner les erreurs en JSON (format ApiResponse)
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
