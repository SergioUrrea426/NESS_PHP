<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class SeguridadInicialSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['codigo' => 'ADSIS', 'nombre' => 'Administrador del Sistema', 'descripcion' => 'Seguridad, usuarios, roles y auditoría', 'nivel_jerarquia' => 100, 'estado' => true],
            ['codigo' => 'AC', 'nombre' => 'Administrador Comercial', 'descripcion' => 'Supervisión comercial global y postventa', 'nivel_jerarquia' => 50, 'estado' => true],
            ['codigo' => 'ASC', 'nombre' => 'Asesor Comercial', 'descripcion' => 'Gestión de cartera asignada', 'nivel_jerarquia' => 10, 'estado' => true],
        ];

        foreach ($roles as $rol) {
            DB::table('seguridad.roles')->updateOrInsert(
                ['codigo' => $rol['codigo']],
                $rol
            );
        }

        $idAdsis = DB::table('seguridad.roles')->where('codigo', 'ADSIS')->value('id_rol');

        if (DB::table('seguridad.usuarios')->where('username', 'admin.ness')->exists()) {
            return;
        }

        $input = [
            'password' => (string) config('ness_seguridad.initial_admin_password'),
            'telefono' => (string) config('ness_seguridad.initial_admin_phone'),
        ];

        Validator::make($input, [
            'password' => ['required', 'string', Password::min(16)->mixedCase()->numbers()->symbols()],
            'telefono' => ['required', 'string', 'max:30'],
        ])->validate();

        if ($idAdsis === null) {
            throw new RuntimeException('The ADSIS role could not be created.');
        }

        $hashArgon2id = Hash::driver('argon2id')->make($input['password'], [
            'memory' => 65536,
            'time' => 4,
            'threads' => 1,
        ]);

        DB::table('seguridad.usuarios')->updateOrInsert(
            ['username' => 'admin.ness'],
            [
                'id_rol' => $idAdsis,
                'nombres' => 'Administrador Sistema NESS',
                'email' => 'admin@nesssoft.local',
                'password_hash' => $hashArgon2id,
                'telefono' => $input['telefono'],
                'estado' => 'ACTIVO',
                'activo_2fa' => true,
                'requiere_cambio_password' => true,
            ]
        );
    }
}