<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use App\Models\Seguridad\Usuario;
use App\Rules\CurrentPasswordMatches;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PasswordUpdateRequest extends FormRequest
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
            'current_password' => [
                'required',
                'string',
                new CurrentPasswordMatches($usuario instanceof Usuario ? $usuario : null),
            ],
            'password' => $this->passwordRules(),
        ];
    }
}
