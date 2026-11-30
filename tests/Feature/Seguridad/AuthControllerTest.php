<?php

use App\Services\Seguridad\AuthSecurityService;

test('login reports lockout times returned as database timestamp strings', function () {
    $service = \Mockery::mock(AuthSecurityService::class);
    $service->shouldReceive('intentarLogin')
        ->once()
        ->andReturn([
            'status' => 'blocked',
            'bloqueo_hasta' => '2026-03-20 14:30:00',
        ]);

    $this->app->instance(AuthSecurityService::class, $service);

    $this->from(route('login'))
        ->post(route('login.attempt'), [
            'username' => 'vendedor',
            'password' => 'incorrecta',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('username');
});
