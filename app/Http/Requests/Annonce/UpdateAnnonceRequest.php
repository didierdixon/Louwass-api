<?php
namespace App\Http\Requests\Annonce;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
class UpdateAnnonceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->id === $this->route('annonce')->user_id
            || $this->user()->role === 'admin';
    }

    public function rules(): array
    {
        return [
            //
        ];
    }
}
