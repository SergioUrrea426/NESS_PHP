<?php

use App\Models\Seguridad\Usuario;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

uses(TestCase::class);

test('accepts valid Argon2id and bcrypt password hashes', function () {
    $argonUser = new Usuario;
    $argonUser->forceFill([
        'password_hash' => Hash::driver('argon2id')->make('correct-password'),
    ]);

    $bcryptUser = new Usuario;
    $bcryptUser->forceFill([
        'password_hash' => Hash::driver('bcrypt')->make('correct-password'),
    ]);

    expect($argonUser->verificarPassword('correct-password'))->toBeTrue();
    expect($bcryptUser->verificarPassword('correct-password'))->toBeTrue();
});

test('rejects incorrect passwords and unsupported hash formats', function () {
    $user = new Usuario;
    $user->forceFill(['password_hash' => Hash::driver('argon2id')->make('correct-password')]);

    expect($user->verificarPassword('wrong-password'))->toBeFalse();

    $user->forceFill(['password_hash' => 'not-a-supported-hash']);

    expect($user->verificarPassword('correct-password'))->toBeFalse();
});
