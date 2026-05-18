<?php
// app/Http/Requests/Annonce/StoreAnnonceRequest.php

namespace App\Http\Requests\Annonce;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreAnnonceRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Seuls propriétaire et agence peuvent publier
        return in_array(auth()->user()->role, ['proprietaire', 'agence', 'admin']);
    }

    public function rules(): array
    {
        return [
            'titre'              => ['required', 'string', 'max:200'],
            'description'        => ['nullable', 'string'],
            'type' => ['required', 'in:chambre,appartement,studio,maison,villa,bureau,terrain,salle,autre'],
            'transaction'        => ['required', 'in:location,vente,courte_duree'],
            'prix'               => ['required', 'numeric', 'min:0'],
            'caution'            => ['nullable', 'integer', 'min:1', 'max:12'],
            'prix_par_nuit'      => ['required_if:transaction,courte_duree', 'nullable', 'numeric', 'min:0'],
'nuits_minimum'      => ['nullable', 'integer', 'min:1'],
'heure_checkin'      => ['nullable', 'date_format:H:i'],
'heure_checkout'     => ['nullable', 'date_format:H:i'],
            'ville'              => ['required', 'string'],
            'adresse'            => ['nullable', 'string'],
            'quartier'    => ['nullable', 'string', 'max:100'],
            'quartier_id'        => ['nullable', 'exists:quartiers,id'],
            'latitude'           => ['nullable', 'numeric'],
            'longitude'          => ['nullable', 'numeric'],
            'chambres'           => ['nullable', 'integer', 'min:0'],
            'salles_de_bain'     => ['nullable', 'integer', 'min:0'],
            'surface'            => ['nullable', 'integer', 'min:0'],
            'type_titre' => ['nullable', 'in:titre_foncier,deliberation,bail_emphyteotique'],
            'meuble'             => ['nullable', 'boolean'],
            'parking'            => ['nullable', 'boolean'],
            'piscine'            => ['nullable', 'boolean'],
            'climatisation'      => ['nullable', 'boolean'],
            'gardien'            => ['nullable', 'boolean'],
            'wifi'               => ['nullable', 'boolean'],
            'terrasse'           => ['nullable', 'boolean'],
            'ascenseur'          => ['nullable', 'boolean'],
            'cuisine_equipee'    => ['nullable', 'boolean'],
            'balcon'             => ['nullable', 'boolean'],
            'telephone_contact'  => ['nullable', 'string'],
            'whatsapp_contact'   => ['nullable', 'string'],
            'email_contact'      => ['nullable', 'email'],
            'nom_proprietaire'   => ['nullable', 'string'],
            'photos'             => ['nullable', 'array', 'max:10'],
            'photos.*'           => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
'capacite'                => ['nullable', 'integer', 'min:1'],
'sonorisation'            => ['nullable', 'boolean'],
'eclairage_evenementiel'  => ['nullable', 'boolean'],
'cuisine_traiteur'        => ['nullable', 'boolean'],
'espace_exterieur'        => ['nullable', 'boolean'],
'salle_vip'               => ['nullable', 'boolean'],
'groupe_electrogene'      => ['nullable', 'boolean'],
'tables_chaises'          => ['nullable', 'boolean'],
'decoration'              => ['nullable', 'boolean'],
'vestiaire'               => ['nullable', 'boolean'],
'ecran_projecteur'        => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'titre.required'       => 'Le titre est obligatoire',
            'type.required'        => 'Le type de bien est obligatoire',
            'type.in'              => 'Type invalide',
            'transaction.required' => 'Le type de transaction est obligatoire',
            'transaction.in'       => 'Transaction invalide (location ou vente)',
            'prix.required'        => 'Le prix est obligatoire',
            'prix.numeric'         => 'Le prix doit être un nombre',
            'ville.required'       => 'La ville est obligatoire',
            'photos.max'           => 'Maximum 10 photos autorisées',
            'photos.*.image'       => 'Chaque fichier doit être une image',
            'photos.*.max'         => 'Chaque photo ne doit pas dépasser 5 Mo',
            'transaction.in'       => 'Transaction invalide (location, vente ou courte_duree)',
            'prix_par_nuit.required_if' => 'Le prix par nuit est obligatoire pour la courte durée',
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

    protected function failedAuthorization()
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Seuls les propriétaires et agences peuvent publier une annonce',
            ], 403)
        );
    }
}
