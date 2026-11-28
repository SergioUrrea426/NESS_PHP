<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Models\Seguridad\Rol;
use App\Models\Seguridad\Usuario;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): Usuario
    {
        Validator::make($input, [
            'nombres' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:pgsql.seguridad.usuarios,username'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:pgsql.seguridad.usuarios,email'],
            'telefono' => ['required', 'string', 'max:30'],
        ])->validate();

        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        $rolInicial = Rol::where('codigo', 'ASC')->where('estado', true)->first()
            ?? Rol::where('codigo', '<>', 'ADSIS')->where('estado', true)->orderBy('nivel_jerarquia')->first();

        if ($rolInicial === null) {
            throw new RuntimeException('No active role is available for user registration.');
        }

        return Usuario::create([
            'id_rol' => $rolInicial->id_rol,
            'nombres' => trim($input['nombres']),
            'username' => strtolower(trim($input['username'])),
            'email' => strtolower(trim($input['email'])),
            'password_hash' => Hash::driver('argon2id')->make($input['password']),
            'telefono' => trim($input['telefono']),
            'estado' => 'ACTIVO',
            'activo_2fa' => true,
            'requiere_cambio_password' => false,
        ]);
    }
}
