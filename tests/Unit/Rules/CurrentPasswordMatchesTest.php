<?php

use App\Models\Seguridad\Usuario;
use App\Rules\CurrentPasswordMatches;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

uses(TestCase::class);

test('accepts the current password for a Usuario model', function () {
    $user = new Usuario;
    $user->forceFill([
        'password_hash' => Hash::driver('argon2id')->make('current-password'),
    ]);

    $validator = Validator::make(
        ['current_password' => 'current-password'],
        ['current_password' => [new CurrentPasswordMatches($user)]],
    );

    expect($validator->passes())->toBeTrue();
});

test('rejects an incorrect password or a missing user', function () {
    $user = new Usuario;
    $user->forceFill([
        'password_hash' => Hash::driver('argon2id')->make('current-password'),
    ]);

    $incorrectPassword = Validator::make(
        ['current_password' => 'wrong-password'],
        ['current_password' => [new CurrentPasswordMatches($user)]],
    );
    $missingUser = Validator::make(
        ['current_password' => 'current-password'],
        ['current_password' => [new CurrentPasswordMatches(null)]],
    );

    expect($incorrectPassword->fails())->toBeTrue();
    expect($missingUser->fails())->toBeTrue();
});
