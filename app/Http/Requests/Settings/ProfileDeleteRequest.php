<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use App\Models\Seguridad\Usuario;
use App\Rules\CurrentPasswordMatches;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileDeleteRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $usuario = $this->user();

        return [
            'password' => [
                'required',
                'string',
                new CurrentPasswordMatches($usuario instanceof Usuario ? $usuario : null),
            ],
        ];
    }
}
