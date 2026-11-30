<?php

use App\Contracts\WhatsAppOtpSenderInterface;
use App\Models\Seguridad\Usuario;
use App\Services\Seguridad\WhatsAppTwoFactorService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

uses(TestCase::class);

test('stores and verifies a keyed OTP in the configured cache store', function () {
    config([
        'app.key' => 'test-app-key',
        'ness_seguridad.otp_cache_store' => 'file',
    ]);

    $sender = new class implements WhatsAppOtpSenderInterface
    {
        public string $codigo = '';

        public function enviarCodigoOtp(Usuario $usuario, string $codigo, int $minutosVigencia): bool
        {
            $this->codigo = $codigo;

            return true;
        }
    };

    $usuario = new Usuario;
    $usuario->forceFill(['id_usuario' => 42]);
    $service = new WhatsAppTwoFactorService($sender);
    $desafio = $service->emitirDesafio($usuario);
    $key = "ness:2fa:whatsapp:{$desafio['desafio_id']}";
    $cache = Cache::store('file');

    try {
        $payload = $cache->get($key);

        expect($desafio['enviado'])->toBeTrue()
            ->and($payload['codigo_hash'])->toBe(hash_hmac('sha256', $sender->codigo, 'test-app-key'))
            ->and(Cache::get($key))->toBeNull()
            ->and($service->verificarYActivar($usuario, $desafio['desafio_id'], $sender->codigo))->toBeTrue();
    } finally {
        $cache->forget($key);
    }
});

test('removes an OTP challenge when WhatsApp delivery fails', function () {
    config(['ness_seguridad.otp_cache_store' => 'file']);

    $sender = new class implements WhatsAppOtpSenderInterface
    {
        public function enviarCodigoOtp(Usuario $usuario, string $codigo, int $minutosVigencia): bool
        {
            return false;
        }
    };

    $usuario = new Usuario;
    $usuario->forceFill(['id_usuario' => 42]);
    $desafio = (new WhatsAppTwoFactorService($sender))->emitirDesafio($usuario);
    $key = "ness:2fa:whatsapp:{$desafio['desafio_id']}";

    expect($desafio['enviado'])->toBeFalse()
        ->and(Cache::store('file')->has($key))->toBeFalse();
});

test('rejects database storage for WhatsApp OTP challenges', function () {
    config(['ness_seguridad.otp_cache_store' => 'database']);

    $sender = new class implements WhatsAppOtpSenderInterface
    {
        public function enviarCodigoOtp(Usuario $usuario, string $codigo, int $minutosVigencia): bool
        {
            return true;
        }
    };

    $usuario = new Usuario;
    $usuario->forceFill(['id_usuario' => 42]);

    expect(fn () => (new WhatsAppTwoFactorService($sender))->emitirDesafio($usuario))
        ->toThrow(LogicException::class, 'WhatsApp OTP cache must not use a database store.');
});
