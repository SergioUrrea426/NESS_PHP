<?php

use App\Models\Seguridad\Usuario;
use App\Services\Seguridad\MetaWhatsAppOtpSender;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

uses(TestCase::class);

test('sends the code through Meta WhatsApp when the driver is capitalized', function () {
    config([
        'ness_seguridad.whatsapp.driver' => 'Meta',
        'ness_seguridad.whatsapp.token' => 'test-token',
        'ness_seguridad.whatsapp.phone_number_id' => '123456789',
        'ness_seguridad.whatsapp.template_name' => 'ness_otp_2fa',
        'ness_seguridad.whatsapp.language_code' => 'es_CO',
        'ness_seguridad.whatsapp.ca_bundle' => 'C:\\php\\cacert.pem',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'graph.facebook.com/*' => function (Request $request, array $options) {
            expect($options['verify'] ?? null)->toBe('C:\\php\\cacert.pem');

            return Http::response(['messages' => [['id' => 'wamid.test']]], 200);
        },
    ]);

    $usuario = new Usuario;
    $usuario->forceFill([
        'id_usuario' => 42,
        'username' => 'prueba',
        'telefono' => '+57 300 123 4567',
    ]);

    $enviado = app(MetaWhatsAppOtpSender::class)->enviarCodigoOtp($usuario, '012345', 5);

    expect($enviado)->toBeTrue();

    Http::assertSent(fn (Request $request) => $request->url() === 'https://graph.facebook.com/v21.0/123456789/messages'
        && $request['to'] === '573001234567'
        && $request['template']['name'] === 'ness_otp_2fa'
        && $request['template']['components'][0]['parameters'][1]['text'] === '012345');
});

test('logs the OTP when the log driver is used locally', function () {
    config([
        'ness_seguridad.whatsapp.driver' => 'log',
        'ness_seguridad.whatsapp.token' => 'test-token',
        'ness_seguridad.whatsapp.phone_number_id' => '123456789',
    ]);

    app()->instance('env', 'local');
    Http::preventStrayRequests();
    Log::spy();

    $usuario = new Usuario;
    $usuario->forceFill([
        'id_usuario' => 42,
        'username' => 'prueba',
        'telefono' => '+57 300 123 4567',
    ]);

    expect(app(MetaWhatsAppOtpSender::class)->enviarCodigoOtp($usuario, '012345', 5))
        ->toBeTrue();

    Log::shouldHaveReceived('info')->once()->with('[NESS 2FA WhatsApp - DEV]', [
        'usuario_id' => 42,
        'username' => 'prueba',
        'otp' => '012345',
        'vigencia_min' => 5,
    ]);
});

test('rejects the log driver outside the local environment', function () {
    config(['ness_seguridad.whatsapp.driver' => 'log']);

    app()->instance('env', 'production');
    Http::preventStrayRequests();
    Log::spy();

    $usuario = new Usuario;
    $usuario->forceFill([
        'id_usuario' => 42,
        'username' => 'prueba',
        'telefono' => '+57 300 123 4567',
    ]);

    expect(app(MetaWhatsAppOtpSender::class)->enviarCodigoOtp($usuario, '012345', 5))
        ->toBeFalse();

    Log::shouldNotHaveReceived('info');
});

test('returns a handled failure when Meta cannot be reached', function () {
    config([
        'ness_seguridad.whatsapp.driver' => 'meta',
        'ness_seguridad.whatsapp.token' => 'test-token',
        'ness_seguridad.whatsapp.phone_number_id' => '123456789',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'graph.facebook.com/*' => Http::sequence()->pushFailedConnection('connection failure'),
    ]);
    Log::spy();

    $usuario = new Usuario;
    $usuario->forceFill([
        'id_usuario' => 42,
        'username' => 'prueba',
        'telefono' => '+57 300 123 4567',
    ]);

    expect(app(MetaWhatsAppOtpSender::class)->enviarCodigoOtp($usuario, '012345', 5))
        ->toBeFalse();

    Log::shouldHaveReceived('error')->once()->withArgs(
        fn (string $message, array $context): bool => $message === '[NESS 2FA WhatsApp - META] No fue posible conectar con Meta para enviar el código OTP.'
            && ($context['usuario_id'] ?? null) === 42
            && is_string($context['error'] ?? null)
    );
});
