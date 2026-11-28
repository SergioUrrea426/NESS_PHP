<?php

namespace App\Rules;

use App\Models\Seguridad\Usuario;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CurrentPasswordMatches implements ValidationRule
{
    public function __construct(private readonly ?Usuario $usuario) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$this->usuario?->verificarPassword((string) $value)) {
            $fail(__('The current password is incorrect.'));
        }
    }
}
